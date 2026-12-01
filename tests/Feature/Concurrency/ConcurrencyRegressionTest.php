<?php

use App\Actions\Booking\CreateIntervalReservationAction;
use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Enums\ReservationStatus;
use App\Exceptions\BookingConflictException;
use App\Models\AuditLog;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->create();
    $this->intervalAction = app(CreateIntervalReservationAction::class);
    $this->slotAction = app(CreateTableSlotReservationAction::class);
    ['table' => $this->table, 'slot' => $this->slot] = regressionCanteenSet();
});

test('BR-11 positive: the first of two competing interval requests wins', function () {
    $winner = $this->intervalAction->execute($this->user, $this->facility, regressionRoomPayload());

    expect($winner->status)->toBe(ReservationStatus::Pending)
        ->and(Reservation::query()->count())->toBe(1)
        ->and(ReservationStatusHistory::query()->count())->toBe(1)
        ->and(AuditLog::query()->count())->toBe(1);
});

test('BR-11 negative: the losing interval request gets a consistent conflict and leaves no partial rows', function () {
    $this->intervalAction->execute($this->user, $this->facility, regressionRoomPayload());

    expect(fn () => $this->intervalAction->execute(
        User::factory()->create(),
        $this->facility,
        regressionRoomPayload(['starts_at' => '10:30', 'ends_at' => '11:30']),
    ))->toThrow(BookingConflictException::class, 'reservasi lain');

    expect(Reservation::query()->count())->toBe(1)
        ->and(AuditLog::query()->count())->toBe(1)
        ->and(ReservationStatusHistory::query()->count())->toBe(1);
});

test('BR-11 negative: even a raw duplicate interval row is caught by the availability guard', function () {
    $first = $this->intervalAction->execute($this->user, $this->facility, regressionRoomPayload());

    // Ruangan tidak memakai unique index interval: integritas dijaga lock + query bentrok.
    // Baris yang disisipkan langsung tetap harus terlihat oleh request berikutnya.
    DB::table('reservations')->insert([
        'code' => 'RSV-REGRESSION-2',
        'user_id' => User::factory()->create()->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '2026-12-02 03:00:00',
        'ends_at' => '2026-12-02 04:00:00',
        'status' => 'pending',
        'participant_count' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => $this->intervalAction->execute(
        User::factory()->create(),
        $this->facility,
        regressionRoomPayload(),
    ))->toThrow(BookingConflictException::class);

    expect($first->fresh()->status)->toBe(ReservationStatus::Pending)
        ->and(Reservation::query()->count())->toBe(2);
});

test('BR-12 positive: an active slot with enough seats is approved and claimed once', function () {
    $reservation = $this->slotAction->execute($this->user, $this->table, $this->slot, [
        'service_date' => '2026-12-02',
        'participant_count' => 4,
    ]);

    expect($reservation->status)->toBe(ReservationStatus::Approved)
        ->and(SlotClaim::query()->count())->toBe(1)
        ->and($reservation->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('11:00');
});

test('BR-12 negative: inactivating a slot, a table, or exceeding seats blocks the booking', function (string $cause) {
    if ($cause === 'slot') {
        $this->slot->update(['is_active' => false]);
        $participants = 4;
    } elseif ($cause === 'table') {
        $this->table->update(['is_active' => false]);
        $participants = 4;
    } else {
        $participants = 5;
    }

    /** @var CanteenTable $table */
    $table = $this->table->fresh();
    /** @var TimeSlot $slot */
    $slot = $this->slot->fresh();

    expect(fn () => $this->slotAction->execute($this->user, $table, $slot, [
        'service_date' => '2026-12-02',
        'participant_count' => $participants,
    ]))->toThrow(BookingConflictException::class);

    expect(Reservation::query()->count())->toBe(0)
        ->and(SlotClaim::query()->count())->toBe(0);
})->with(['slot', 'table', 'seats']);

test('BR-12 negative: a claimed slot can never be claimed by a second user', function () {
    $this->slotAction->execute($this->user, $this->table, $this->slot, [
        'service_date' => '2026-12-02',
        'participant_count' => 4,
    ]);

    expect(fn () => $this->slotAction->execute(
        User::factory()->create(),
        $this->table,
        $this->slot,
        ['service_date' => '2026-12-02', 'participant_count' => 2],
    ))->toThrow(BookingConflictException::class, 'sudah dipesan');

    expect(Reservation::query()->count())->toBe(1)
        ->and(SlotClaim::query()->count())->toBe(1);
});

test('BR-12 negative: a direct duplicate claim violates the unique index', function () {
    $reservation = $this->slotAction->execute($this->user, $this->table, $this->slot, [
        'service_date' => '2026-12-02',
        'participant_count' => 4,
    ]);

    expect(fn () => SlotClaim::query()->create([
        'reservation_id' => $reservation->id,
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02',
    ]))->toThrow(QueryException::class);
});

test('BR-11 positive: a released claim makes the same slot bookable again without overlap', function () {
    $first = $this->slotAction->execute($this->user, $this->table, $this->slot, [
        'service_date' => '2026-12-02',
        'participant_count' => 4,
    ]);

    app(StateTransitionService::class)->transition(
        $first,
        ReservationStatus::Cancelled,
        $this->user,
        'Membatalkan regresi.',
    );

    $second = $this->slotAction->execute(
        User::factory()->create(),
        $this->table,
        $this->slot,
        ['service_date' => '2026-12-02', 'participant_count' => 2],
    );

    expect($second->status)->toBe(ReservationStatus::Approved)
        ->and(SlotClaim::query()->count())->toBe(1)
        ->and(Reservation::query()->whereIn('status', ['pending', 'approved', 'checked_in'])->count())->toBe(1)
        ->and(CarbonImmutable::instance($second->starts_at)->utc()->toIso8601String())
        ->toBe('2026-12-02T04:00:00+00:00');
});
