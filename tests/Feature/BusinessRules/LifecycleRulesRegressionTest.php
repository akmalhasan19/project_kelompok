<?php

use App\Enums\ReservationStatus;
use App\Exceptions\ReservationTransitionException;
use App\Jobs\SendReservationEmailJob;
use App\Mail\ReservationNotificationMail;
use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\SlotClaim;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Booking\StateTransitionService;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
});

test('BR-07 positive: the owner cancels a pending reservation before the cutoff', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 07:00', 'Asia/Jakarta'));
    $reservation = regressionPendingRoom($this->facility, $this->user);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), ['reason' => 'Rapat dibatalkan panitia.'])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Cancelled->value);

    expect($reservation->fresh()->cancellation_reason)->toBe('Rapat dibatalkan panitia.')
        ->and(ReservationStatusHistory::query()->where('to_status', 'cancelled')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.cancelled')->count())->toBe(1);
});

test('BR-07 negative: cancellation after the cutoff is rejected', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 08:30', 'Asia/Jakarta'));
    $reservation = regressionPendingRoom($this->facility, $this->user);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), ['reason' => 'Terlambat membatalkan.'])
        ->assertStatus(409);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending)
        ->and(AuditLog::query()->where('action', 'reservation.cancelled')->count())->toBe(0);
});

test('BR-07 negative: a checked-in reservation cannot be cancelled by its owner', function () {
    $reservation = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), ['reason' => 'Ingin membatalkan.'])
        ->assertForbidden();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::CheckedIn);
});

test('BR-07 negative: cancellation without a reason is rejected with a field error', function () {
    $reservation = regressionPendingRoom($this->facility, $this->user);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');
});

test('BR-07 positive: an admin force-cancels a checked-in reservation with reason and audit', function () {
    $admin = User::factory()->admin()->create();
    $reservation = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => now(),
    ]);

    $this->actingAs($admin)
        ->postJson(route('bookings.cancel', $reservation), ['reason' => 'Force cancel oleh admin.'])
        ->assertOk();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($reservation->fresh()->cancellation_reason)->toBe('Force cancel oleh admin.')
        ->and(AuditLog::query()->where('action', 'reservation.cancelled')->count())->toBe(1);
});

test('BR-08 positive: an approved reservation with no check-in past grace becomes no_show and releases the claim', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta'));
    ['table' => $table, 'slot' => $slot] = regressionCanteenSet();

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);

    SlotClaim::query()->create([
        'reservation_id' => $reservation->id,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
    ]);

    $this->artisan('reservations:release-no-show')->assertSuccessful();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::NoShow)
        ->and(SlotClaim::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'reservation.no_show')->count())->toBe(1);
});

test('BR-08 negative: reservations inside grace or already checked in are never marked no_show', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta'));

    $insideGrace = Reservation::factory()->approved()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:55', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 12:55', 'Asia/Jakarta')->utc(),
    ]);

    $checkedIn = Reservation::factory()->checkedIn()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->artisan('reservations:release-no-show')->assertSuccessful();

    expect($insideGrace->fresh()->status)->toBe(ReservationStatus::Approved)
        ->and($checkedIn->fresh()->status)->toBe(ReservationStatus::CheckedIn)
        ->and(AuditLog::query()->where('action', 'reservation.no_show')->count())->toBe(0);
});

test('BR-09 positive: pending to approved is a valid transition and records the actor', function () {
    $reservation = regressionPendingRoom($this->facility, $this->user);

    app(StateTransitionService::class)->transition(
        $reservation,
        ReservationStatus::Approved,
        $this->manager,
        'Disetujui manager.',
    );

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved)
        ->and($reservation->fresh()->approved_by)->toBe($this->manager->id)
        ->and(ReservationStatusHistory::query()->where('to_status', 'approved')->count())->toBe(1);
});

test('BR-09 negative: an illegal transition is rejected without history or audit', function () {
    $reservation = regressionPendingRoom($this->facility, $this->user);
    $beforeHistory = ReservationStatusHistory::query()->count();
    $beforeAudit = AuditLog::query()->count();

    expect(fn () => app(StateTransitionService::class)->transition(
        $reservation,
        ReservationStatus::Completed,
        $this->manager,
    ))->toThrow(ReservationTransitionException::class);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending)
        ->and(ReservationStatusHistory::query()->count())->toBe($beforeHistory)
        ->and(AuditLog::query()->count())->toBe($beforeAudit);
});

test('BR-10 positive: every status change writes history and audit inside the same transaction', function () {
    $reservation = regressionPendingRoom($this->facility, $this->user);

    app(StateTransitionService::class)->transition(
        $reservation,
        ReservationStatus::Cancelled,
        $this->user,
        'Jadwal bentrok.',
    );

    $history = ReservationStatusHistory::query()->where('to_status', 'cancelled')->sole();
    $audit = AuditLog::query()->where('action', 'reservation.cancelled')->sole();

    expect($history->changed_by)->toBe($this->user->id)
        ->and($history->reason)->toBe('Jadwal bentrok.')
        ->and($audit->user_id)->toBe($this->user->id)
        ->and($audit->old_values)->toBe(['status' => 'pending'])
        ->and($audit->new_values['status'])->toBe('cancelled');
});

test('BR-10 negative: audit never persists passwords or tokens', function () {
    $log = app(AuditLogService::class)->record(
        action: 'security.regression',
        subject: $this->user,
        actor: $this->manager,
        newValues: [
            'status' => 'approved',
            'password' => 'rahasia',
            'nested' => ['token' => 'tok-123', 'safe' => 'ok'],
        ],
    );

    expect($log->new_values)->toBe(['status' => 'approved', 'nested' => ['safe' => 'ok']])
        ->and(json_encode($log->getAttributes()))->not->toContain('rahasia')
        ->and(json_encode($log->getAttributes()))->not->toContain('tok-123');
});

test('BR-14 positive: approval succeeds when capacity, blackout, and conflicts are still clean', function () {
    $reservation = regressionPendingRoom($this->facility, $this->user, ['participant_count' => 10]);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation), ['notes' => 'Kunci di resepsionis.'])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Approved->value);

    expect($reservation->fresh()->approved_by)->toBe($this->manager->id)
        ->and(AuditLog::query()->where('action', 'reservation.approved')->count())->toBe(1);
});

test('BR-14 negative: approval revalidates capacity and conflicts and stays pending on conflict', function (string $cause) {
    $reservation = regressionPendingRoom($this->facility, $this->user, ['participant_count' => 18]);

    if ($cause === 'capacity') {
        $this->facility->update(['capacity' => 10]);
    } else {
        Reservation::factory()->approved()->create([
            'facility_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => CarbonImmutable::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
        ]);
    }

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation))
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending)
        ->and(AuditLog::query()->where('action', 'reservation.approved')->count())->toBe(0);
})->with(['capacity', 'conflict']);

test('BR-16 positive: a manager may approve a reservation of an assigned facility', function () {
    $reservation = regressionPendingRoom($this->facility, $this->user);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation))
        ->assertOk();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved);
});

test('BR-16 negative: a manager cannot approve a reservation of an unassigned facility', function () {
    $otherFacility = makeAvailabilityFacility();
    $reservation = regressionPendingRoom($otherFacility, $this->user);
    $otherManager = User::factory()->manager()->create();

    $this->actingAs($otherManager)
        ->postJson(route('manager.reservations.approve', $reservation))
        ->assertForbidden();

    $this->actingAs($otherManager)
        ->getJson(route('manager.reservations.index', ['facility_id' => $otherFacility->id]))
        ->assertForbidden();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending);
});

test('BR-17 positive: one event key produces exactly one notification and one queued email', function () {
    Queue::fake();

    $eventKey = 'regression:'.$this->user->id.':created';

    app(NotificationService::class)->notify($this->user, $eventKey, 'regression', 'Judul', 'Isi');
    app(NotificationService::class)->notify($this->user, $eventKey, 'regression', 'Judul', 'Isi');

    expect(Notification::query()->where('event_key', $eventKey)->count())->toBe(1);

    Queue::assertPushed(SendReservationEmailJob::class, 1);
});

test('BR-17 negative: retrying an email job never sends a duplicate message', function () {
    Mail::fake();

    $eventKey = 'regression:'.$this->user->id.':email';
    $notification = app(NotificationService::class)->notify(
        $this->user,
        $eventKey,
        'regression',
        'Judul',
        'Isi',
        sendEmail: false,
    );

    $job = new SendReservationEmailJob((int) $notification->id, $eventKey);
    $job->handle();
    $job->handle();

    Mail::assertSent(ReservationNotificationMail::class, 1);

    expect($notification->fresh()->emailed_at)->not->toBeNull();
});

test('BR-18 positive: check-in within the early window succeeds once', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:40', 'Asia/Jakarta'));
    Mail::fake();

    $reservation = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::Approved,
        'expires_at' => null,
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);

    expect($reservation->fresh()->checked_in_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'reservation.checked_in')->count())->toBe(1);
});

test('BR-18 negative: duplicate or out-of-window check-in is rejected without duplicate audit', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:40', 'Asia/Jakarta'));
    Mail::fake();

    $valid = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::Approved,
        'expires_at' => null,
    ]);

    $this->actingAs($this->user)->postJson(route('bookings.check-in', $valid))->assertOk();
    $this->actingAs($this->user)->postJson(route('bookings.check-in', $valid))->assertStatus(409);

    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:15', 'Asia/Jakarta'));
    $tooEarly = regressionPendingRoom($this->facility, $this->user, [
        'status' => ReservationStatus::Approved,
        'expires_at' => null,
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)->postJson(route('bookings.check-in', $tooEarly))->assertStatus(409);

    expect($tooEarly->fresh()->status)->toBe(ReservationStatus::Approved)
        ->and(AuditLog::query()->where('action', 'reservation.checked_in')->count())->toBe(1);
});

test('BR-19 positive: jpeg and png images within 2 MB are stored with generated names', function (string $extension) {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $facility = Facility::factory()->create();

    $this->actingAs($admin)->post(
        route('admin.facilities.images.store', $facility),
        ['image' => UploadedFile::fake()->image('ruang.'.$extension, 800, 600)],
    )->assertSessionHasNoErrors();

    $image = $facility->images()->sole();

    expect($image->path)->toStartWith('facilities/'.$facility->id.'/')
        ->and($image->path)->not->toContain('ruang');

    Storage::disk('public')->assertExists($image->path);
})->with(['jpg', 'png']);

test('BR-19 negative: disallowed MIME and oversized files never reach storage', function (string $kind) {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $facility = Facility::factory()->create();

    $file = $kind === 'php'
        ? UploadedFile::fake()->create('shell.php', 10, 'application/x-php')
        : UploadedFile::fake()->image('besar.jpg', 1200, 800)->size(3000);

    $this->actingAs($admin)->post(
        route('admin.facilities.images.store', $facility),
        ['image' => $file],
    )->assertSessionHasErrors('image');

    expect(FacilityImage::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
})->with(['php', 'oversized']);
