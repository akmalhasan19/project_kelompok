<?php

namespace App\Mail;

use App\Models\Notification;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email notifikasi reservasi dengan format waktu lokal Asia/Jakarta (WIB).
 */
class ReservationNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    private const ALLOWED_TEMPLATES = [
        'reservation-created',
        'approved',
        'rejected',
        'cancelled',
        'reminder',
        'reminder-1d',
        'reminder-4h',
    ];

    public function __construct(
        public readonly Notification $notificationRecord,
        public readonly ?Reservation $reservation = null,
        public readonly string $template = 'reservation-created',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[CampusSpace] '.$this->notificationRecord->title,
        );
    }

    public function content(): Content
    {
        $view = in_array($this->template, self::ALLOWED_TEMPLATES, true)
            ? 'emails.'.$this->template
            : 'emails.reservation-created';

        $timezone = 'Asia/Jakarta';
        $reservation = $this->reservation;
        $startLocal = $reservation?->starts_at?->setTimezone($timezone);
        $endLocal = $reservation?->ends_at?->setTimezone($timezone);

        $resourceName = 'CampusSpace';
        $locationName = null;

        if ($reservation !== null) {
            if ($reservation->facility_id !== null) {
                $resourceName = $reservation->facility->name ?? 'Ruangan Kampus';
                $locationName = $reservation->facility->building->name ?? null;
            } else {
                $resourceName = sprintf(
                    '%s — Meja %s',
                    $reservation->canteenTable->canteen->name ?? 'Kantin Kampus',
                    $reservation->canteenTable->code ?? '-',
                );
                $locationName = $reservation->canteenTable->canteen->location ?? null;
            }
        }

        return new Content(
            view: $view,
            with: [
                'title' => $this->notificationRecord->title,
                'body' => $this->notificationRecord->body,
                'recipientName' => $this->notificationRecord->user->name ?? 'Pengguna',
                'reservationCode' => $reservation?->code,
                'resourceName' => $resourceName,
                'statusLabel' => $reservation?->status->label(),
                'purpose' => $reservation?->purpose,
                'locationName' => $locationName,
                'scheduleLocal' => $startLocal && $endLocal
                    ? $startLocal->format('d M Y, H:i').'–'.$endLocal->format('H:i').' WIB'
                    : null,
                'detailUrl' => $this->notificationRecord->url
                    ? url($this->notificationRecord->url)
                    : url('/notifications'),
            ],
        );
    }
}
