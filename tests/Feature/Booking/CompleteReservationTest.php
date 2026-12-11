<?php

use App\Actions\Booking\CreateIntervalReservationAction;
use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Enums\ReservationStatus;
use App\Exceptions\BookingConflictException;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\StateTransitionService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->user()->create();
    $this->otherUser = User::factory()->user()->create();

    $this->checkedInRoom = fn (array $overrides = []): Reservation => Reservation::factory()
        ->checkedIn()
        ->create(array_merge([
            'user_id' => $this->user->id,
            'facility_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
            'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        ], $overrides));

    $this->checkedInCanteenSet = function (User $owner): array {
        $canteen = Canteen::factory()->create([
            'open_time' => '10:00:00',
            'close_time' => '15:00:00',
        ]);
        $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
        $slot = TimeSlot::factory()->create([
            'canteen_id' => $canteen->id,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
        ]);

        $reservation = app(CreateTableSlotReservationAction::class)->execute($owner, $table, $slot, [
            'service_date' => '2026-12-02',
            'participant_count' => 4,
            'purpose' => 'Makan siang',
            'contact_phone' => '081234567890',
        ]);

        app(StateTransitionService::class)->transition($reservation, ReservationStatus::CheckedIn, $owner);

        return [
            'canteen' => $canteen,
            'table' => $table,
            'slot' => $slot,
            'reservation' => $reservation->fresh(),
        ];
    };
});

test('owner can complete a checked-in room reservation with a single history and audit entry', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 10:30', 'Asia/Jakarta'));

    $reservation = ($this->checkedInRoom)();

    $this->actingAs($this->user)
        ->postJson(route('bookings.complete', $reservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Completed->value);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Completed)
        ->and($reservation->fresh()->completed_at)->not->toBeNull()
        ->and(ReservationStatusHistory::query()
            ->where('reservation_id', $reservation->id)
            ->where('to_status', ReservationStatus::Completed->value)
            ->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.completed')->count())->toBe(1);
});

test('completing a room reservation frees the remaining interval for a new overlapping booking', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $reservation = ($this->checkedInRoom)();

    $payload = [
        'service_date' => '2026-12-02',
        'starts_at' => '10:30',
        'ends_at' => '11:30',
        'participant_count' => 10,
        'purpose' => 'Rapat organisasi',
        'contact_phone' => '081234567890',
    ];

    expect(fn () => app(CreateIntervalReservationAction::class)->execute($this->otherUser, $this->facility, $payload))
        ->toThrow(BookingConflictException::class);

    $this->actingAs($this->user)
        ->postJson(route('bookings.complete', $reservation))
        ->assertOk();

    $newReservation = app(CreateIntervalReservationAction::class)->execute($this->otherUser, $this->facility, $payload);

    expect($newReservation->status)->toBe(ReservationStatus::Pending);
});

test('canteen owner can self-release a checked-in table booking and the slot can be booked again', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $set = ($this->checkedInCanteenSet)($this->user);
    $reservation = $set['reservation'];

    expect(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(1);

    $this->actingAs($this->user)
        ->postJson(route('bookings.complete', $reservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Completed->value);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Completed)
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(0);

    $rebooked = app(CreateTableSlotReservationAction::class)->execute($this->otherUser, $set['table'], $set['slot'], [
        'service_date' => '2026-12-02',
        'participant_count' => 2,
        'purpose' => 'Makan siang lain',
        'contact_phone' => '081234567891',
    ]);

    expect($rebooked->status)->toBe(ReservationStatus::Approved);
});

test('assigned canteen staff can complete a checked-in table booking but other staff and random users cannot', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $set = ($this->checkedInCanteenSet)($this->user);
    $reservation = $set['reservation'];

    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($set['canteen']);

    $otherStaff = User::factory()->canteenStaff()->create();

    $this->actingAs($this->otherUser)
        ->postJson(route('bookings.complete', $reservation))
        ->assertForbidden();

    $this->actingAs($otherStaff)
        ->postJson(route('bookings.complete', $reservation))
        ->assertForbidden();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::CheckedIn);

    $this->actingAs($staff)
        ->postJson(route('bookings.complete', $reservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Completed->value);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Completed);
});

test('completing a reservation that is not checked in is rejected with 409', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 10:30', 'Asia/Jakarta'));

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.complete', $reservation))
        ->assertStatus(409);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved)
        ->and(AuditLog::query()->where('action', 'reservation.completed')->count())->toBe(0);
});

test('completing another users checked-in reservation is forbidden and a second completion returns 409', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 10:30', 'Asia/Jakarta'));

    $reservation = ($this->checkedInRoom)();

    $this->actingAs($this->otherUser)
        ->postJson(route('bookings.complete', $reservation))
        ->assertForbidden();

    $this->actingAs($this->user)
        ->postJson(route('bookings.complete', $reservation))
        ->assertOk();

    $this->actingAs($this->user)
        ->postJson(route('bookings.complete', $reservation))
        ->assertStatus(409);

    expect(ReservationStatusHistory::query()
        ->where('reservation_id', $reservation->id)
        ->where('to_status', ReservationStatus::Completed->value)
        ->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.completed')->count())->toBe(1);
});

test('complete scheduler does not write a second transition after a manual completion', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 10:30', 'Asia/Jakarta'));

    $reservation = ($this->checkedInRoom)();

    $this->actingAs($this->user)
        ->postJson(route('bookings.complete', $reservation))
        ->assertOk();

    $this->travelTo(Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta'));
    $this->artisan('reservations:complete')->assertSuccessful();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Completed)
        ->and(ReservationStatusHistory::query()
            ->where('reservation_id', $reservation->id)
            ->where('to_status', ReservationStatus::Completed->value)
            ->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.completed')->count())->toBe(1);
});
