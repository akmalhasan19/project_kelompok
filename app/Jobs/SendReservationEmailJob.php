<?php

namespace App\Jobs;

use App\Mail\ReservationNotificationMail;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Pengiriman email notifikasi reservasi melalui database queue secara idempotent.
 *
 * Retry maksimal 3 kali dengan exponential backoff [10, 30, 60] detik.
 * Kolom `emailed_at` memastikan retry tidak pernah menggandakan email (BR-17).
 */
class SendReservationEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $notificationId,
        public readonly string $eventKey,
        public readonly string $template = 'reservation-created',
    ) {}

    public function handle(): void
    {
        $notification = Notification::query()
            ->with([
                'user:id,name,email',
                'reservation.facility:id,name,building_id',
                'reservation.facility.building:id,name',
                'reservation.canteenTable:id,canteen_id,code',
                'reservation.canteenTable.canteen:id,name,location',
            ])
            ->find($this->notificationId);

        if (! $notification instanceof Notification || $notification->emailed_at !== null) {
            return;
        }

        $email = $notification->user?->email;

        if (! is_string($email) || $email === '') {
            return;
        }

        Mail::to($email)->send(new ReservationNotificationMail(
            $notification,
            $notification->reservation,
            $this->template,
        ));

        $notification->forceFill(['emailed_at' => now()])->save();
    }
}
