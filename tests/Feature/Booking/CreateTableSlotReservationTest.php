<?php

use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Enums\ReservationStatus;
use App\Exceptions\BookingConflictException;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Availability\AvailabilityService;
use App\Services\Booking\SlotClaimService;
use App\Services\Booking\StateTransitionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    $this->table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $this->canteen->id]);
    $this->slot = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
    ]);

    $this->user = User::factory()->create();
    $this->action = app(CreateTableSlotReservationAction::class);

    $this->payload = [
        'service_date' => '2026-12-02',
        'participant_count' => 4,
        'purpose' => 'Makan siang',
        'contact_phone' => '081234567890',
    ];
});

test('a table slot booking is approved and claimed immediately', function () {
    $reservation = $this->action->execute($this->user, $this->table, $this->slot, $this->payload);

    expect($reservation->status)->toBe(ReservationStatus::Approved)
        ->and($reservation->canteen_table_id)->toBe($this->table->id)
        ->and($reservation->time_slot_id)->toBe($this->slot->id)
        ->and($reservation->service_date->toDateString())->toBe('2026-12-02')
        ->and($reservation->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('11:00')
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(1)
        ->and($reservation->histories()->count())->toBe(1);
});

test('a multi slot booking claims every slot and spans the full range', function () {
    $this->slot->update(['sort_order' => 1]);
    $secondSlot = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '11:30:00',
        'end_time' => '12:00:00',
        'sort_order' => 2,
    ]);

    $reservation = $this->action->execute($this->user, $this->table, $this->slot, [
        ...$this->payload,
        'slot_count' => 2,
    ]);

    expect($reservation->slot_count)->toBe(2)
        ->and($reservation->time_slot_id)->toBe($this->slot->id)
        ->and($reservation->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('11:00')
        ->and($reservation->ends_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('12:00')
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->pluck('time_slot_id')->sort()->values()->all())
        ->toBe(collect([$this->slot->id, $secondSlot->id])->sort()->values()->all());
});

test('a multi slot booking is rejected when a later slot is already taken', function () {
    $this->slot->update(['sort_order' => 1]);
    $secondSlot = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '11:30:00',
        'end_time' => '12:00:00',
        'sort_order' => 2,
    ]);

    $this->action->execute($this->user, $this->table, $secondSlot, $this->payload);

    expect(fn () => $this->action->execute($this->user, $this->table, $this->slot, [
        ...$this->payload,
        'slot_count' => 2,
    ]))->toThrow(BookingConflictException::class, 'Slot pada meja ini sudah dipesan.');

    expect(Reservation::query()->count())->toBe(1)
        ->and(SlotClaim::query()->count())->toBe(1);
});

test('a multi slot booking requires consecutive slots', function () {
    $this->slot->update(['sort_order' => 1]);
    TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '12:15:00',
        'end_time' => '12:45:00',
        'sort_order' => 2,
    ]);

    expect(fn () => $this->action->execute($this->user, $this->table, $this->slot, [
        ...$this->payload,
        'slot_count' => 2,
    ]))->toThrow(BookingConflictException::class, 'Slot untuk durasi ini tidak berurutan.');

    expect(Reservation::query()->count())->toBe(0);
});

test('the same table and slot can only be booked once', function () {
    $this->action->execute($this->user, $this->table, $this->slot, $this->payload);

    expect(fn () => $this->action->execute(
        User::factory()->create(),
        $this->table,
        $this->slot,
        $this->payload,
    ))->toThrow(BookingConflictException::class, 'sudah dipesan');

    expect(Reservation::query()->count())->toBe(1)
        ->and(SlotClaim::query()->count())->toBe(1);
});

test('participants may not exceed the table seat count', function () {
    expect(fn () => $this->action->execute($this->user, $this->table, $this->slot, [
        ...$this->payload,
        'participant_count' => 5,
    ]))->toThrow(BookingConflictException::class, 'kapasitas meja (4 kursi)');

    expect(Reservation::query()->count())->toBe(0);
});

test('an inactive slot is rejected', function () {
    $this->slot->update(['is_active' => false]);

    expect(fn () => $this->action->execute($this->user, $this->table, $this->slot->refresh(), $this->payload))
        ->toThrow(BookingConflictException::class, 'Slot waktu tidak tersedia');
});

test('cancelling a table booking releases the claim and the slot', function () {
    $reservation = $this->action->execute($this->user, $this->table, $this->slot, $this->payload);

    app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::Cancelled, $this->user, 'Batal makan siang.');

    expect(SlotClaim::query()->count())->toBe(0);

    $availability = app(AvailabilityService::class)->forCanteenTable($this->table, '2026-12-02', 4);
    $slot = collect($availability['slots'])->firstWhere('local_start', '11:00');

    expect($slot['available'])->toBeTrue();
});

test('every terminal status releases the slot claim', function (string $status) {
    $reservation = $this->action->execute($this->user, $this->table, $this->slot, $this->payload);

    expect(SlotClaim::query()->count())->toBe(1);

    app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::from($status), $this->user, 'Selesai otomatis.');

    expect(SlotClaim::query()->count())->toBe(0);
})->with(['cancelled', 'no_show', 'expired']);

test('a rejected reservation releases the slot claim', function () {
    $reservation = Reservation::factory()->pending()->create([
        'facility_id' => null,
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta'),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:30', 'Asia/Jakarta'),
    ]);

    app(SlotClaimService::class)->claim($reservation);
    expect(SlotClaim::query()->count())->toBe(1);

    app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::Rejected, $this->user, 'Ditolak manager.');

    expect(SlotClaim::query()->count())->toBe(0);
});

test('the database rejects two claims for the same table slot and date', function () {
    $first = $this->action->execute($this->user, $this->table, $this->slot, $this->payload);

    expect(fn () => DB::table('slot_claims')->insert([
        'reservation_id' => $first->id,
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02 00:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
