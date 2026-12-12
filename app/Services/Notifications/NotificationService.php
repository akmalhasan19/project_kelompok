<?php

namespace App\Services\Notifications;

use App\Enums\ReservationStatus;
use App\Jobs\SendReservationEmailJob;
use App\Models\BlackoutDate;
use App\Models\CanteenBlackout;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Service notifikasi terpusat (in-app + email antrean) yang idempotent per event_key.
 */
class NotificationService
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    /**
     * Buat atau ambil notifikasi idempotent berdasarkan `event_key`, lalu antrekan email bila perlu.
     */
    public function notify(
        User $recipient,
        string $eventKey,
        string $type,
        string $title,
        string $body,
        ?Reservation $reservation = null,
        ?string $url = null,
        bool $sendEmail = true,
        ?string $emailTemplate = null,
    ): Notification {
        try {
            $notification = Notification::query()->firstOrCreate(
                ['event_key' => $eventKey],
                [
                    'user_id' => $recipient->getKey(),
                    'reservation_id' => $reservation?->getKey(),
                    'type' => $type,
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                ],
            );
        } catch (QueryException) {
            /** @var Notification $notification */
            $notification = Notification::query()
                ->where('event_key', $eventKey)
                ->firstOrFail();
        }

        if ($sendEmail && $notification->wasRecentlyCreated && $notification->emailed_at === null) {
            SendReservationEmailJob::dispatch(
                (int) $notification->getKey(),
                $eventKey,
                $emailTemplate ?? 'reservation-created',
            );
        }

        return $notification;
    }

    /**
     * Notifikasi saat reservasi baru dibuat (pemilik + manager bila pending).
     */
    public function notifyReservationCreated(Reservation $reservation): void
    {
        $reservation->loadMissing(['user', 'facility.managers', 'canteenTable.canteen']);

        $owner = $reservation->user;

        if ($owner instanceof User) {
            $isPending = $reservation->status === ReservationStatus::Pending;

            $this->notify(
                recipient: $owner,
                eventKey: "reservation:{$reservation->getKey()}:created:user:{$owner->getKey()}",
                type: 'reservation_created',
                title: $isPending
                    ? "Reservasi {$reservation->code} Menunggu Persetujuan"
                    : "Reservasi {$reservation->code} Disetujui Otomatis",
                body: sprintf(
                    'Reservasi %s untuk %s pada %s telah tercatat dengan status %s.',
                    $reservation->code,
                    $this->resourceLabel($reservation),
                    $this->scheduleLabel($reservation),
                    $reservation->status->label(),
                ),
                reservation: $reservation,
                url: route('bookings.show', $reservation, false),
                sendEmail: true,
                emailTemplate: $isPending ? 'reservation-created' : 'approved',
            );
        }

        if ($reservation->status === ReservationStatus::Pending && $reservation->facility !== null) {
            foreach ($reservation->facility->managers as $manager) {
                $this->notify(
                    recipient: $manager,
                    eventKey: "reservation:{$reservation->getKey()}:created:manager:{$manager->getKey()}",
                    type: 'reservation_pending_review',
                    title: "Permintaan Approval Baru: {$reservation->code}",
                    body: sprintf(
                        '%s mengajukan reservasi %s pada %s. Silakan tinjau di antrean manager.',
                        $owner->name ?? 'Pengguna',
                        $this->resourceLabel($reservation),
                        $this->scheduleLabel($reservation),
                    ),
                    reservation: $reservation,
                    url: route('manager.reservations.index', [], false),
                    sendEmail: true,
                    emailTemplate: 'reservation-created',
                );
            }
        }
    }

    public function notifyReservationApproved(Reservation $reservation, ?string $notes = null): void
    {
        $reservation->loadMissing(['user', 'facility', 'canteenTable.canteen']);

        if (! $reservation->user instanceof User) {
            return;
        }

        $noteSuffix = $notes !== null && $notes !== '' ? " Catatan manager: {$notes}" : '';

        $this->notify(
            recipient: $reservation->user,
            eventKey: "reservation:{$reservation->getKey()}:approved:user:{$reservation->user->getKey()}",
            type: 'reservation_approved',
            title: "Reservasi {$reservation->code} Disetujui",
            body: sprintf(
                'Reservasi Anda untuk %s pada %s telah disetujui.%s',
                $this->resourceLabel($reservation),
                $this->scheduleLabel($reservation),
                $noteSuffix,
            ),
            reservation: $reservation,
            url: route('bookings.show', $reservation, false),
            sendEmail: true,
            emailTemplate: 'approved',
        );
    }

    public function notifyReservationRejected(Reservation $reservation, ?string $reason = null): void
    {
        $reservation->loadMissing(['user', 'facility', 'canteenTable.canteen']);

        if (! $reservation->user instanceof User) {
            return;
        }

        $reasonSuffix = $reason !== null && $reason !== '' ? " Alasan: {$reason}" : '';

        $this->notify(
            recipient: $reservation->user,
            eventKey: "reservation:{$reservation->getKey()}:rejected:user:{$reservation->user->getKey()}",
            type: 'reservation_rejected',
            title: "Reservasi {$reservation->code} Ditolak",
            body: sprintf(
                'Maaf, reservasi Anda untuk %s pada %s tidak dapat disetujui.%s',
                $this->resourceLabel($reservation),
                $this->scheduleLabel($reservation),
                $reasonSuffix,
            ),
            reservation: $reservation,
            url: route('bookings.show', $reservation, false),
            sendEmail: true,
            emailTemplate: 'rejected',
        );
    }

    public function notifyReservationCancelled(Reservation $reservation, ?string $reason = null): void
    {
        $reservation->loadMissing(['user', 'facility', 'canteenTable.canteen']);

        if (! $reservation->user instanceof User) {
            return;
        }

        $reasonSuffix = $reason !== null && $reason !== '' ? " Alasan: {$reason}" : '';

        $this->notify(
            recipient: $reservation->user,
            eventKey: "reservation:{$reservation->getKey()}:cancelled:user:{$reservation->user->getKey()}",
            type: 'reservation_cancelled',
            title: "Reservasi {$reservation->code} Dibatalkan",
            body: sprintf(
                'Reservasi untuk %s pada %s telah dibatalkan.%s',
                $this->resourceLabel($reservation),
                $this->scheduleLabel($reservation),
                $reasonSuffix,
            ),
            reservation: $reservation,
            url: route('bookings.show', $reservation, false),
            sendEmail: true,
            emailTemplate: 'cancelled',
        );
    }

    public function notifyReservationCheckedIn(Reservation $reservation): void
    {
        $reservation->loadMissing(['user', 'facility', 'canteenTable.canteen']);

        if (! $reservation->user instanceof User) {
            return;
        }

        $this->notify(
            recipient: $reservation->user,
            eventKey: "reservation:{$reservation->getKey()}:checked_in:user:{$reservation->user->getKey()}",
            type: 'reservation_checked_in',
            title: "Check-in Berhasil: {$reservation->code}",
            body: sprintf(
                'Anda telah berhasil check-in untuk %s (%s). Selamat menggunakan fasilitas kampus.',
                $this->resourceLabel($reservation),
                $this->scheduleLabel($reservation),
            ),
            reservation: $reservation,
            url: route('bookings.show', $reservation, false),
            sendEmail: false,
        );
    }

    /**
     * Beri tahu pemilik saat approval gagal karena konflik baru (EC-05).
     *
     * Dipanggil di luar transaksi yang gagal agar notifikasi tidak ikut di-rollback.
     * `event_key` stabil membuat pesan tetap idempotent bila manager mencoba ulang.
     */
    public function notifyApprovalBlocked(Reservation $reservation, string $reason): void
    {
        $reservation->loadMissing('user');

        if (! $reservation->user instanceof User) {
            return;
        }

        $this->notify(
            recipient: $reservation->user,
            eventKey: sprintf(
                'reservation:%d:approval_blocked:user:%d',
                $reservation->getKey(),
                $reservation->user->getKey(),
            ),
            type: 'approval_blocked',
            title: "Persetujuan Tertunda: {$reservation->code}",
            body: sprintf(
                'Reservasi %s belum dapat disetujui. %s Silakan hubungi pengelola fasilitas.',
                $reservation->code,
                $reason,
            ),
            reservation: $reservation,
            url: route('bookings.show', $reservation, false),
            sendEmail: false,
        );
    }

    /**
     * Kirim pengingat reservasi untuk satu horizon.
     *
     * @param  string  $horizon  Horizon pengingat: `'1d'` (H-1 hari) atau `'4h'` (H-4 jam).
     * @return Notification Notifikasi hasil `notify()`; `wasRecentlyCreated` menandai pengingat baru.
     *
     * @throws InvalidArgumentException Bila horizon tidak dikenal atau reservasi tanpa pemilik.
     */
    public function notifyReminder(Reservation $reservation, string $horizon): Notification
    {
        if (! in_array($horizon, ['1d', '4h'], true)) {
            throw new InvalidArgumentException(
                "Horizon pengingat tidak dikenal: '{$horizon}'. Gunakan '1d' untuk H-1 hari atau '4h' untuk H-4 jam.",
            );
        }

        $reservation->loadMissing(['user', 'facility', 'canteenTable.canteen']);

        if (! $reservation->user instanceof User) {
            throw new InvalidArgumentException(
                "Reservasi {$reservation->getKey()} tidak memiliki pemilik, sehingga pengingat tidak dapat dikirim.",
            );
        }

        $resourceLabel = $this->resourceLabel($reservation);

        return $this->notify(
            recipient: $reservation->user,
            eventKey: "reservation:{$reservation->getKey()}:reminder-{$horizon}:user:{$reservation->user->getKey()}",
            type: 'reservation_reminder',
            title: $this->reminderTitle($reservation, $horizon, $resourceLabel),
            body: $horizon === '1d'
                ? sprintf(
                    'Jadwal reservasi Anda untuk %s akan dimulai pada %s. Mohon siapkan keperluan Anda dan lakukan check-in tepat waktu.',
                    $resourceLabel,
                    $this->scheduleLabel($reservation),
                )
                : sprintf(
                    'Jadwal reservasi Anda untuk %s akan segera dimulai pada %s. Jangan lupa lakukan check-in tepat waktu.',
                    $resourceLabel,
                    $this->scheduleLabel($reservation),
                ),
            reservation: $reservation,
            url: route('bookings.show', $reservation, false),
            sendEmail: true,
            emailTemplate: $horizon === '1d' ? 'reminder-1d' : 'reminder-4h',
        );
    }

    /**
     * Susun judul pengingat yang membedakan tahap horizon, resource, kode, dan jadwal.
     */
    private function reminderTitle(Reservation $reservation, string $horizon, string $resourceLabel): string
    {
        $start = $reservation->starts_at?->copy()->setTimezone(self::LOCAL_TIMEZONE);

        if ($start === null) {
            return "Pengingat Reservasi {$reservation->code}";
        }

        return sprintf(
            '[%s] %s — %s · %s WIB',
            $horizon === '1d' ? 'H-1 Hari' : 'H-4 Jam',
            $resourceLabel,
            $reservation->code,
            $start->translatedFormat('d M, H:i'),
        );
    }

    /**
     * Notifikasi untuk reservasi yang terdampak blackout baru (EC-09).
     *
     * @param  Collection<int, Reservation>  $affectedReservations
     */
    public function notifyBlackoutImpact(BlackoutDate $blackout, Collection $affectedReservations): void
    {
        foreach ($affectedReservations as $reservation) {
            $reservation->loadMissing(['user', 'facility']);

            if (! $reservation->user instanceof User) {
                continue;
            }

            $this->notify(
                recipient: $reservation->user,
                eventKey: "blackout:{$blackout->getKey()}:reservation:{$reservation->getKey()}",
                type: 'blackout_impact',
                title: "Perhatian Jadwal: Blackout pada {$this->resourceLabel($reservation)}",
                body: sprintf(
                    'Jadwal blackout "%s" ditambahkan dan beririsan dengan reservasi %s (%s). Pengelola akan meninjau reservasi Anda.',
                    $blackout->title,
                    $reservation->code,
                    $this->scheduleLabel($reservation),
                ),
                reservation: $reservation,
                url: route('bookings.show', $reservation, false),
                sendEmail: true,
                emailTemplate: 'reminder',
            );
        }
    }

    /**
     * Beri tahu pemilik reservasi meja yang terdampak tutup kantin.
     *
     * @param  Collection<int, Reservation>  $affectedReservations
     */
    public function notifyCanteenBlackoutImpact(CanteenBlackout $blackout, Collection $affectedReservations): void
    {
        $blackout->loadMissing('canteen');
        $canteenName = $blackout->canteen->name ?? 'Kantin Kampus';

        foreach ($affectedReservations as $reservation) {
            $reservation->loadMissing(['user', 'canteenTable.canteen']);

            if (! $reservation->user instanceof User) {
                continue;
            }

            $this->notify(
                recipient: $reservation->user,
                eventKey: "canteen_blackout:{$blackout->getKey()}:reservation:{$reservation->getKey()}",
                type: 'canteen_blackout_impact',
                title: "Perhatian Jadwal: {$canteenName} Tutup Sementara",
                body: sprintf(
                    'Jadwal tutup "%s" beririsan dengan reservasi meja %s (%s). Pengelola akan menindaklanjuti reservasi Anda.',
                    $blackout->title,
                    $reservation->code,
                    $this->scheduleLabel($reservation),
                ),
                reservation: $reservation,
                url: route('bookings.show', $reservation, false),
                sendEmail: true,
                emailTemplate: 'reminder',
            );
        }
    }

    private function resourceLabel(Reservation $reservation): string
    {
        if ($reservation->facility_id !== null) {
            return $reservation->facility->name ?? 'Ruangan Kampus';
        }

        return sprintf(
            '%s (Meja %s)',
            $reservation->canteenTable->canteen->name ?? 'Kantin Kampus',
            $reservation->canteenTable->code ?? '-',
        );
    }

    private function scheduleLabel(Reservation $reservation): string
    {
        $start = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $end = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

        if ($start === null || $end === null) {
            return 'jadwal terkait';
        }

        return $start->format('d M Y, H:i').'–'.$end->format('H:i').' WIB';
    }
}
