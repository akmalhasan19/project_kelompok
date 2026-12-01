<?php

use App\Jobs\SendReservationEmailJob;
use App\Mail\ReservationNotificationMail;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->user = User::factory()->user()->create();
    $this->facility = makeAvailabilityFacility(['name' => 'Lab Pemrograman']);
});

test('notification service dispatches SendReservationEmailJob with minimal payload', function () {
    Queue::fake();

    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
    ]);

    app(NotificationService::class)->notifyReservationApproved($reservation, 'Silakan gunakan ruangan.');

    Queue::assertPushed(SendReservationEmailJob::class, function (SendReservationEmailJob $job): bool {
        return $job->template === 'approved' && $job->tries === 3;
    });
});

test('email job sends formatted Jakarta time and does not duplicate on retry', function () {
    Mail::fake();

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $notification = app(NotificationService::class)->notify(
        recipient: $this->user,
        eventKey: "reservation:{$reservation->id}:email:retry-test",
        type: 'reservation_approved',
        title: "Reservasi {$reservation->code} Disetujui",
        body: 'Reservasi Anda telah disetujui.',
        reservation: $reservation,
        url: route('bookings.show', $reservation, false),
        sendEmail: false,
    );

    $job = new SendReservationEmailJob($notification->id, $notification->event_key, 'approved');
    $job->handle();

    // Simulate job retry after email was already sent
    $job->handle();

    Mail::assertSent(ReservationNotificationMail::class, 1);
    Mail::assertSent(ReservationNotificationMail::class, function (ReservationNotificationMail $mail) use ($reservation): bool {
        $rendered = $mail->render();

        return $mail->hasTo($this->user->email)
            && str_contains($rendered, (string) $reservation->code)
            && str_contains($rendered, '10:00–11:00 WIB');
    });
});

test('all five email templates render cleanly with reservation details', function (string $template) {
    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-03 14:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 15:00', 'Asia/Jakarta')->utc(),
    ]);

    $notification = app(NotificationService::class)->notify(
        recipient: $this->user,
        eventKey: "template-test:{$template}:{$reservation->id}",
        type: $template,
        title: "Judul {$template}",
        body: 'Detail notifikasi reservasi.',
        reservation: $reservation,
        url: route('bookings.show', $reservation, false),
        sendEmail: false,
    );

    $html = (new ReservationNotificationMail($notification, $reservation, $template))->render();

    expect($html)
        ->toContain((string) $reservation->code)
        ->toContain('14:00–15:00 WIB')
        ->toContain('Lab Pemrograman');
})->with(['reservation-created', 'approved', 'rejected', 'cancelled', 'reminder']);
