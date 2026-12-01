<?php

use App\Actions\Booking\CreateIntervalReservationAction;
use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Enums\ReservationStatus;
use App\Exceptions\BookingConflictException;
use App\Jobs\SendReservationEmailJob;
use App\Models\AuditLog;
use App\Models\FacilityImage;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\User;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\BookingRulesDto;
use App\Services\Availability\RuleResolver;
use App\Services\Availability\Strategies\IntervalBookingStrategy;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->user()->create();
    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);
    $this->strategy = app(IntervalBookingStrategy::class);
});

test('EC-01: instants remain correctly ordered across a DST boundary', function () {
    $rules = BookingRulesDto::fromArray([
        'timezone' => 'America/New_York',
        'buffer_minutes' => 0,
        'min_duration_minutes' => 30,
        'max_duration_minutes' => 240,
        'min_notice_hours' => 0,
        'max_advance_days' => 0,
        'weekly_quota' => 0,
        'capacity' => 20,
    ]);

    $context = AvailabilityContext::make('interval', $this->facility, '2026-11-01', $rules, 1);
    $daylight = CarbonImmutable::parse('2026-11-01T01:30:00-04:00');
    $standard = CarbonImmutable::parse('2026-11-01T01:30:00-05:00');

    expect($context->serviceDateString())->toBe('2026-11-01')
        ->and($context->toUtc($daylight)->toIso8601String())->toBe('2026-11-01T05:30:00+00:00')
        ->and($context->toUtc($standard)->toIso8601String())->toBe('2026-11-01T06:30:00+00:00')
        ->and($context->toUtc($standard)->greaterThan($context->toUtc($daylight)))->toBeTrue()
        ->and($context->atLocalTime('09:00')->format('Y-m-d H:i'))->toBe('2026-11-01 09:00');
});

test('EC-02: an overnight room booking is stored as a valid UTC interval', function () {
    $this->facility->operatingHours()
        ->where('day_of_week', 3)
        ->update(['opens_at' => '20:00:00', 'closes_at' => '02:00:00']);
    $this->facility->unsetRelation('operatingHours');

    $reservation = app(CreateIntervalReservationAction::class)->execute(
        $this->user,
        $this->facility,
        regressionRoomPayload(['service_date' => '2026-12-02', 'starts_at' => '23:30', 'ends_at' => '00:30']),
    );

    expect(DB::table('reservations')->value('starts_at'))->toBe('2026-12-02 16:30:00')
        ->and(DB::table('reservations')->value('ends_at'))->toBe('2026-12-02 17:30:00')
        ->and($reservation->ends_at->greaterThan($reservation->starts_at))->toBeTrue()
        ->and($reservation->service_date->toDateString())->toBe('2026-12-02');
});

test('EC-03: a booking that crosses the closing time is rejected', function () {
    $inside = availabilityContextForFacility($this->facility, '2026-12-02', '20:00', '21:00');
    $crossing = availabilityContextForFacility($this->facility, '2026-12-02', '20:30', '21:30');

    expect($this->strategy->isAvailable($inside))->toBeTrue()
        ->and($this->strategy->isAvailable($crossing))->toBeFalse()
        ->and($this->strategy->explainUnavailable($crossing))->toContain('jam operasional');
});

test('EC-04: a full canteen slot does not disturb approval of a room elsewhere', function () {
    ['table' => $table, 'slot' => $slot] = regressionCanteenSet();

    app(CreateTableSlotReservationAction::class)->execute($this->user, $table, $slot, [
        'service_date' => '2026-12-02',
        'participant_count' => 4,
    ]);

    $room = regressionPendingRoom($this->facility, $this->user);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $room))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Approved->value);

    expect(SlotClaim::query()->count())->toBe(1)
        ->and(Reservation::query()->where('canteen_table_id', $table->id)->count())->toBe(1);
});

test('EC-05: approval is rejected when the canteen slot fills up and the owner is notified', function () {
    ['table' => $table, 'slot' => $slot] = regressionCanteenSet();
    $admin = User::factory()->admin()->create();

    $pending = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
        'participant_count' => 4,
    ]);

    SlotClaim::query()->create([
        'reservation_id' => $pending->id,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
    ]);

    // Reservasi lain mengisi kombinasi meja/slot/tanggal yang sama setelah pending dibuat.
    Reservation::factory()->approved()->create([
        'user_id' => User::factory()->create()->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($admin)
        ->postJson(route('manager.reservations.approve', $pending))
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($pending->fresh()->status)->toBe(ReservationStatus::Pending)
        ->and(Notification::query()
            ->where('user_id', $this->user->id)
            ->where('type', 'approval_blocked')
            ->count())->toBe(1);
});

test('EC-06: a checked-in reservation rejects owner cancellation but allows audited admin force-cancel', function () {
    $admin = User::factory()->admin()->create();
    $reservation = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), ['reason' => 'Ingin membatalkan.'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->postJson(route('bookings.cancel', $reservation), ['reason' => 'Force cancel terverifikasi.'])
        ->assertOk();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($reservation->fresh()->cancellation_reason)->toBe('Force cancel terverifikasi.')
        ->and(AuditLog::query()->where('action', 'reservation.cancelled')->count())->toBe(1);
});

test('EC-07: expiry and approval never both win, and the loser gets a consistent response', function () {
    $expiredFirst = regressionPendingRoom($this->facility, $this->user, [
        'expires_at' => CarbonImmutable::parse('2026-12-01 07:00', 'Asia/Jakarta')->utc(),
    ]);
    $approvedFirst = regressionPendingRoom($this->facility, $this->user, [
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
        'expires_at' => CarbonImmutable::parse('2026-12-02 08:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->artisan('reservations:expire')->assertSuccessful();

    expect($expiredFirst->fresh()->status)->toBe(ReservationStatus::Expired);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $expiredFirst))
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $approvedFirst))
        ->assertOk();

    $this->artisan('reservations:expire')->assertSuccessful();

    expect($approvedFirst->fresh()->status)->toBe(ReservationStatus::Approved)
        ->and(AuditLog::query()->where('action', 'reservation.expired')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.approved')->count())->toBe(1);
});

test('EC-08: two users competing for one table and slot leave exactly one active claim', function () {
    ['table' => $table, 'slot' => $slot] = regressionCanteenSet();
    $action = app(CreateTableSlotReservationAction::class);

    $action->execute($this->user, $table, $slot, [
        'service_date' => '2026-12-02',
        'participant_count' => 4,
    ]);

    expect(fn () => $action->execute(
        User::factory()->user()->create(),
        $table,
        $slot,
        ['service_date' => '2026-12-02', 'participant_count' => 2],
    ))->toThrow(BookingConflictException::class);

    expect(Reservation::query()->count())->toBe(1)
        ->and(SlotClaim::query()->count())->toBe(1);
});

test('EC-09: a blackout added after approval keeps the booking and notifies the owner for review', function () {
    Mail::fake();

    $approved = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::Approved,
        'expires_at' => null,
        'service_date' => '2026-12-03',
        'starts_at' => CarbonImmutable::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)->post(route('manager.blackouts.store'), [
        'facility_id' => $this->facility->id,
        'title' => 'Perawatan mendadak',
        'starts_at' => '2026-12-03 09:00',
        'ends_at' => '2026-12-03 12:00',
    ])->assertRedirect()->assertSessionHas('warning');

    expect($approved->fresh()->status)->toBe(ReservationStatus::Approved)
        ->and(Notification::query()->where('type', 'blackout_impact')->where('user_id', $this->user->id)->count())->toBe(1);
});

test('EC-10: the buffer makes apparently adjacent bookings conflict', function () {
    ensureAvailabilityReservationTables();

    seedAvailabilityReservation([
        'facility_id' => $this->facility->id,
        'status' => 'approved',
        'starts_at' => availabilityUtc('2026-12-02 10:00'),
        'ends_at' => availabilityUtc('2026-12-02 11:00'),
    ]);

    $tooClose = availabilityContextForFacility($this->facility, '2026-12-02', '11:10', '12:10');
    $farEnough = availabilityContextForFacility($this->facility, '2026-12-02', '11:20', '12:20');

    expect($this->strategy->isAvailable($tooClose))->toBeFalse()
        ->and($this->strategy->isAvailable($farEnough))->toBeTrue();
});

test('EC-11: only active statuses count towards the weekly quota', function () {
    ensureAvailabilityReservationTables();

    foreach (['cancelled', 'rejected', 'no_show', 'expired'] as $status) {
        seedAvailabilityReservation([
            'user_id' => $this->user->id,
            'facility_id' => $this->facility->id,
            'status' => $status,
            'starts_at' => availabilityUtc('2026-12-02 08:00'),
            'ends_at' => availabilityUtc('2026-12-02 09:00'),
        ]);
    }

    $rules = app(RuleResolver::class)->forFacility($this->facility);
    $context = AvailabilityContext::make('interval', $this->facility, '2026-12-04', $rules, 5, $this->user)
        ->withSchedule(
            CarbonImmutable::parse('2026-12-04 10:00', 'Asia/Jakarta')->utc(),
            CarbonImmutable::parse('2026-12-04 11:00', 'Asia/Jakarta')->utc(),
        );

    expect($this->strategy->isAvailable($context))->toBeTrue();

    DB::table('reservations')->where('user_id', $this->user->id)->update(['status' => 'pending']);

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('Kuota reservasi mingguan');
});

test('EC-12: participants above capacity are refused with a clear reason and no reservation', function () {
    $response = $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        ...regressionRoomPayload(['participant_count' => 21]),
    ]);

    $response->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($response->json('message'))->toContain('kapasitas fasilitas')
        ->and(Reservation::query()->count())->toBe(0);
});

test('EC-13: a second check-in is rejected without a second audit row', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:40', 'Asia/Jakarta'));
    Mail::fake();

    $reservation = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::Approved,
        'expires_at' => null,
    ]);

    $this->actingAs($this->user)->postJson(route('bookings.check-in', $reservation))->assertOk();
    $this->actingAs($this->user)->postJson(route('bookings.check-in', $reservation))->assertStatus(409);

    expect(AuditLog::query()->where('action', 'reservation.checked_in')->count())->toBe(1)
        ->and($reservation->fresh()->histories()->where('to_status', 'checked_in')->count())->toBe(1);
});

test('EC-14: no-show and check-in are mutually exclusive under the row lock', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta'));
    Mail::fake();

    $noShowWins = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->artisan('reservations:release-no-show')->assertSuccessful();

    expect($noShowWins->fresh()->status)->toBe(ReservationStatus::NoShow);

    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $noShowWins))
        ->assertStatus(409);

    // Urutan sebaliknya: check-in menang, scheduler tidak boleh mengubah status lagi.
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:40', 'Asia/Jakarta'));
    $checkInWins = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::Approved,
        'expires_at' => null,
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)->postJson(route('bookings.check-in', $checkInWins))->assertOk();

    $this->travelTo(Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta'));
    $this->artisan('reservations:release-no-show')->assertSuccessful();

    expect($checkInWins->fresh()->status)->toBe(ReservationStatus::CheckedIn)
        ->and(AuditLog::query()->where('action', 'reservation.no_show')->count())->toBe(1);
});

test('EC-15: a failed email job leaves the booking intact and retryable', function () {
    Queue::fake();

    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        ...regressionRoomPayload(),
    ])->assertCreated();

    Queue::assertPushed(SendReservationEmailJob::class);

    $notification = Notification::query()->where('type', 'reservation_created')->sole();
    $job = new SendReservationEmailJob((int) $notification->id, $notification->event_key);

    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP tidak tersedia'));

    try {
        $job->handle();
    } catch (RuntimeException) {
        // Kegagalan job tidak boleh menghapus reservasi.
    }

    expect(Reservation::query()->count())->toBe(1)
        ->and($notification->fresh()->emailed_at)->toBeNull()
        ->and($job->tries)->toBe(3)
        ->and($job->backoff)->toBe([10, 30, 60]);
});

test('EC-16: a dangerous upload is rejected before any file reaches storage', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(
        route('admin.facilities.images.store', $this->facility),
        ['image' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')],
    )->assertSessionHasErrors('image');

    expect(FacilityImage::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('EC-17: invalid date input is refused before querying availability', function () {
    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        ...regressionRoomPayload(['service_date' => '32-13-2026']),
    ])->assertStatus(422)->assertJsonValidationErrors('service_date');

    $availabilityQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query): bool => str_contains($query, 'from "reservations"'))
        ->all();

    DB::disableQueryLog();

    expect($availabilityQueries)->toBeEmpty()
        ->and(Reservation::query()->count())->toBe(0);
});

test('EC-18: closing time before opening time is treated as overnight, not invalid', function () {
    $this->facility->operatingHours()
        ->where('day_of_week', 3)
        ->update(['opens_at' => '20:00:00', 'closes_at' => '02:00:00']);
    $this->facility->unsetRelation('operatingHours');

    $hour = $this->facility->operatingHours()->where('day_of_week', 3)->sole();

    $insideOvernight = availabilityContextForFacility($this->facility, '2026-12-03', '01:00', '01:30');
    $afterClose = availabilityContextForFacility($this->facility, '2026-12-03', '03:00', '03:30');

    expect($hour->isOvernight())->toBeTrue()
        ->and($this->strategy->isAvailable($insideOvernight))->toBeTrue()
        ->and($this->strategy->isAvailable($afterClose))->toBeFalse();
});
