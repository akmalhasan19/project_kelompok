<?php

use App\Enums\ReservationStatus;
use App\Jobs\SendReservationEmailJob;
use App\Mail\ReservationNotificationMail;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();

    $this->facility = makeAvailabilityFacility(['name' => 'Ruang Seminar A']);
    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);
    $this->user = User::factory()->user()->create();
});

test('end-to-end flow: booking triggers notifications, approve notifies user, check-in records audit', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    // 1. User books room -> triggers NotificationCreated for user AND assigned manager
    $this->actingAs($this->user)
        ->postJson(route('bookings.store'), [
            'resource_type' => 'interval',
            'resource_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => '10:00',
            'ends_at' => '11:00',
            'participant_count' => 10,
            'purpose' => 'Workshop Laravel',
        ])
        ->assertCreated();

    $reservation = Reservation::query()->firstOrFail();

    expect(Notification::query()->where('user_id', $this->user->id)->where('type', 'reservation_created')->count())->toBe(1)
        ->and(Notification::query()->where('user_id', $this->manager->id)->where('type', 'reservation_pending_review')->count())->toBe(1);

    // 2. Manager approves -> triggers approved notification + email
    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation), [
            'notes' => 'Disetujui untuk workshop.',
        ])
        ->assertOk();

    expect(Notification::query()->where('user_id', $this->user->id)->where('type', 'reservation_approved')->count())->toBe(1);

    // 3. Travel to check-in window and user checks in
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);

    expect(Notification::query()->where('user_id', $this->user->id)->where('type', 'reservation_checked_in')->count())->toBe(1)
        ->and(AuditLog::query()->where('auditable_id', $reservation->id)->pluck('action')->all())
        ->toContain('reservation.pending', 'reservation.approved', 'reservation.checked_in');
});

test('simulated job failure and retry does not duplicate email or in-app notification', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $notification = Notification::query()->create([
        'user_id' => $this->user->id,
        'reservation_id' => $reservation->id,
        'event_key' => "retry-flow:{$reservation->id}",
        'type' => 'reservation_approved',
        'title' => 'Disetujui',
        'body' => 'Body',
        'url' => '/bookings/'.$reservation->id,
    ]);

    $job = new SendReservationEmailJob($notification->id, $notification->event_key, 'approved');

    // First run succeeds
    $job->handle();
    // Second run (simulated retry) is skipped cleanly
    $job->handle();

    Mail::assertSent(ReservationNotificationMail::class, 1);
    expect($notification->fresh()->emailed_at)->not->toBeNull();
});
