<?php

use App\Actions\Booking\CreateIntervalReservationAction;
use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Enums\ReservationStatus;
use App\Events\BlackoutImpactDetected;
use App\Exceptions\BookingConflictException;
use App\Models\BlackoutDate;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\User;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\RuleResolver;
use App\Services\Availability\Strategies\IntervalBookingStrategy;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->create();
    $this->strategy = app(IntervalBookingStrategy::class);
    $this->action = app(CreateIntervalReservationAction::class);
});

test('BR-01 positive: a free interval is available and the booking becomes a holding reservation', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeTrue();

    $reservation = $this->action->execute($this->user, $this->facility, regressionRoomPayload());

    expect($reservation->status)->toBe(ReservationStatus::Pending)
        ->and($reservation->status->isHolding())->toBeTrue()
        ->and($reservation->starts_at->toIso8601String())->toBe('2026-12-02T03:00:00+00:00');
});

test('BR-01 positive: terminal reservations never hold an interval', function (string $status) {
    ensureAvailabilityReservationTables();

    seedAvailabilityReservation([
        'facility_id' => $this->facility->id,
        'status' => $status,
        'starts_at' => availabilityUtc('2026-12-02 10:00'),
        'ends_at' => availabilityUtc('2026-12-02 11:00'),
    ]);

    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeTrue();
})->with(['cancelled', 'rejected', 'no_show', 'expired']);

test('BR-01 negative: pending, approved, and checked_in intervals all block an overlap', function (string $status) {
    ensureAvailabilityReservationTables();

    seedAvailabilityReservation([
        'facility_id' => $this->facility->id,
        'status' => $status,
        'starts_at' => availabilityUtc('2026-12-02 10:30'),
        'ends_at' => availabilityUtc('2026-12-02 11:30'),
    ]);

    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('reservasi lain');
})->with(['pending', 'approved', 'checked_in']);

test('BR-02 positive: buffer and operating hours allow bookings outside the widened interval', function () {
    ensureAvailabilityReservationTables();

    seedAvailabilityReservation([
        'facility_id' => $this->facility->id,
        'status' => 'approved',
        'starts_at' => availabilityUtc('2026-12-02 10:00'),
        'ends_at' => availabilityUtc('2026-12-02 11:00'),
    ]);

    $before = availabilityContextForFacility($this->facility, '2026-12-02', '08:30', '09:30');
    $after = availabilityContextForFacility($this->facility, '2026-12-02', '11:20', '12:20');

    expect($this->strategy->isAvailable($before))->toBeTrue()
        ->and($this->strategy->isAvailable($after))->toBeTrue();
});

test('BR-02 negative: buffer and operating hours reject too-close and out-of-hours bookings', function () {
    ensureAvailabilityReservationTables();

    seedAvailabilityReservation([
        'facility_id' => $this->facility->id,
        'status' => 'approved',
        'starts_at' => availabilityUtc('2026-12-02 10:00'),
        'ends_at' => availabilityUtc('2026-12-02 11:00'),
    ]);

    $before = availabilityContextForFacility($this->facility, '2026-12-02', '09:00', '09:50');
    $after = availabilityContextForFacility($this->facility, '2026-12-02', '11:10', '12:10');
    $outOfHours = availabilityContextForFacility($this->facility, '2026-12-02', '06:00', '07:00');

    expect($this->strategy->isAvailable($before))->toBeFalse()
        ->and($this->strategy->isAvailable($after))->toBeFalse()
        ->and($this->strategy->isAvailable($outOfHours))->toBeFalse()
        ->and($this->strategy->explainUnavailable($outOfHours))->toContain('jam operasional');
});

test('BR-03 positive: a blackout outside the interval does not block a booking', function () {
    BlackoutDate::factory()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    expect($this->strategy->isAvailable(
        availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00'),
    ))->toBeTrue();
});

test('BR-03 negative: a blackout overlapping the interval blocks a new booking', function () {
    BlackoutDate::factory()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('blackout');
});

test('BR-03 positive: a blackout added after approval flags existing reservations for review', function () {
    $this->seed(RolePermissionSeeder::class);
    Event::fake([BlackoutImpactDetected::class]);

    $manager = User::factory()->manager()->create();
    $manager->managedFacilities()->attach($this->facility->id);

    $approved = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::Approved,
        'expires_at' => null,
        'service_date' => '2026-12-03',
        'starts_at' => CarbonImmutable::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($manager)->post(route('manager.blackouts.store'), [
        'facility_id' => $this->facility->id,
        'title' => 'Perawatan AC',
        'starts_at' => '2026-12-03 09:00',
        'ends_at' => '2026-12-03 12:00',
    ])->assertRedirect()->assertSessionHas('warning');

    expect($approved->fresh()->status)->toBe(ReservationStatus::Approved);

    Event::assertDispatched(
        BlackoutImpactDetected::class,
        fn (BlackoutImpactDetected $event): bool => $event->affectedReservations->contains('id', $approved->id),
    );
});

test('BR-04 positive: a booking inside the notice and advance window is available', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeTrue();
});

test('BR-04 negative: bookings too soon or too far away are rejected', function (string $date, string $from, string $to, string $reason) {
    $context = availabilityContextForFacility($this->facility, $date, $from, $to);

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain($reason);
})->with([
    'too soon' => ['2026-12-01', '09:00', '10:00', 'minimal 2 jam'],
    'too far' => ['2026-12-20', '10:00', '11:00', 'maksimal 14 hari'],
]);

test('BR-05 positive: duration at both allowed bounds is available', function (string $end) {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', $end);

    expect($this->strategy->isAvailable($context))->toBeTrue();
})->with(['10:30', '14:00']);

test('BR-05 negative: duration outside the bounds and a full weekly quota are rejected', function (string $end, string $reason) {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', $end);

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain($reason);
})->with([
    'too short' => ['10:20', 'Durasi minimal'],
    'too long' => ['15:00', 'Durasi maksimal'],
]);

test('BR-05 negative: the weekly quota counts only active reservations', function () {
    ensureAvailabilityReservationTables();

    for ($i = 0; $i < 3; $i++) {
        seedAvailabilityReservation([
            'user_id' => $this->user->id,
            'facility_id' => $this->facility->id,
            'status' => 'pending',
            'starts_at' => availabilityUtc('2026-12-0'.($i + 1).' 08:00'),
            'ends_at' => availabilityUtc('2026-12-0'.($i + 1).' 09:00'),
        ]);
    }

    $rules = app(RuleResolver::class)->forFacility($this->facility);
    $context = AvailabilityContext::make('interval', $this->facility, '2026-12-04', $rules, 5, $this->user)
        ->withSchedule(
            CarbonImmutable::parse('2026-12-04 10:00', 'Asia/Jakarta')->utc(),
            CarbonImmutable::parse('2026-12-04 11:00', 'Asia/Jakarta')->utc(),
        );

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('Kuota reservasi mingguan');

    DB::table('reservations')
        ->where('user_id', $this->user->id)
        ->update(['status' => 'cancelled']);

    expect($this->strategy->isAvailable($context))->toBeTrue();
});

test('BR-06 positive: a participant count exactly at capacity is accepted', function () {
    expect($this->strategy->isAvailable(
        availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00', 20),
    ))->toBeTrue();
});

test('BR-06 negative: participants above capacity are rejected with an actionable reason', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00', 21);

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('kapasitas fasilitas (20 orang)');

    expect(fn () => $this->action->execute($this->user, $this->facility, regressionRoomPayload([
        'participant_count' => 21,
    ])))->toThrow(BookingConflictException::class, 'kapasitas fasilitas');
});

test('BR-13 positive: rooms require approval while canteen slots auto approve', function () {
    $room = $this->action->execute($this->user, $this->facility, regressionRoomPayload());
    ['table' => $table, 'slot' => $slot] = regressionCanteenSet();

    $canteenReservation = app(CreateTableSlotReservationAction::class)->execute(
        $this->user,
        $table,
        $slot,
        [
            'service_date' => '2026-12-02',
            'participant_count' => 4,
        ],
    );

    expect($room->status)->toBe(ReservationStatus::Pending)
        ->and($canteenReservation->status)->toBe(ReservationStatus::Approved)
        ->and(SlotClaim::query()->where('reservation_id', $canteenReservation->id)->count())->toBe(1);
});

test('BR-13 negative: the approval default is never inverted', function () {
    $autoFacility = makeAvailabilityFacility(['requires_approval' => false]);
    $autoRoom = $this->action->execute($this->user, $autoFacility, regressionRoomPayload());
    ['table' => $table, 'slot' => $slot] = regressionCanteenSet();

    $canteenReservation = app(CreateTableSlotReservationAction::class)->execute(
        $this->user,
        $table,
        $slot,
        ['service_date' => '2026-12-02', 'participant_count' => 4],
    );

    expect($autoRoom->status)->toBe(ReservationStatus::Approved)
        ->and($autoRoom->expires_at)->toBeNull()
        ->and($canteenReservation->status)->not->toBe(ReservationStatus::Pending)
        ->and($canteenReservation->expires_at)->toBeNull();
});

test('BR-15 positive: local and ISO-8601 inputs normalize to the same UTC instant', function () {
    $response = $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '2026-12-02T10:00:00+07:00',
        'ends_at' => '2026-12-02T11:00:00+07:00',
        'participant_count' => 5,
    ])->assertCreated();

    $reservation = Reservation::query()->firstOrFail();

    expect($reservation->starts_at->utc()->toIso8601String())->toBe('2026-12-02T03:00:00+00:00')
        ->and($reservation->ends_at->utc()->toIso8601String())->toBe('2026-12-02T04:00:00+00:00')
        ->and(DB::table('reservations')->value('starts_at'))->toBe('2026-12-02 03:00:00')
        ->and($response->json('reservation.starts_at'))->toBeString();
});

test('BR-15 negative: invalid date or time input is rejected before any availability query', function () {
    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => 'bukan-tanggal',
        'starts_at' => 'bukan-waktu',
        'ends_at' => '11:00',
        'participant_count' => 5,
    ])->assertStatus(422)->assertJsonValidationErrors(['service_date', 'starts_at']);

    $queries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query): bool => str_contains($query, 'from "reservations"'))
        ->all();

    DB::disableQueryLog();

    expect($queries)->toBeEmpty()
        ->and(Reservation::query()->count())->toBe(0);
});

test('BR-20 positive: a pending hold carries a 24 hour expiry', function () {
    $reservation = $this->action->execute($this->user, $this->facility, regressionRoomPayload());

    expect($reservation->expires_at)->not->toBeNull()
        ->and($reservation->expires_at->diffInHours(now(), true))->toBeLessThanOrEqual(24);
});

test('BR-20 negative: only overdue holds expire and the freed interval becomes available again', function () {
    $overdue = regressionPendingRoom($this->facility, $this->user, [
        'expires_at' => CarbonImmutable::parse('2026-12-01 07:00', 'Asia/Jakarta')->utc(),
    ]);
    $stillValid = regressionPendingRoom($this->facility, $this->user, [
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
        'expires_at' => CarbonImmutable::parse('2026-12-02 08:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->artisan('reservations:expire')->assertSuccessful();

    expect($overdue->fresh()->status)->toBe(ReservationStatus::Expired)
        ->and($stillValid->fresh()->status)->toBe(ReservationStatus::Pending)
        ->and($this->strategy->isAvailable(
            availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00'),
        ))->toBeTrue();
});
