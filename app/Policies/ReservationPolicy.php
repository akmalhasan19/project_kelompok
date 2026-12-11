<?php

namespace App\Policies;

use App\Enums\ReservationStatus;
use App\Models\Canteen;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, mixed $reservation = null): bool
    {
        if ($this->owns($user, $reservation) || $user->hasRole('Admin')) {
            return true;
        }

        return $this->canModerate($user, $reservation);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function cancel(User $user, mixed $reservation = null): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        if ($reservation instanceof Reservation && $reservation->status === ReservationStatus::CheckedIn) {
            return false;
        }

        return $this->owns($user, $reservation);
    }

    /**
     * Check-in reservasi.
     *
     * Reservasi meja kantin hanya boleh di-check-in oleh Admin atau penjaga
     * kantin yang ditugaskan pada kantin tersebut. Reservasi ruangan tetap
     * memakai aturan lama (pemilik, Admin, atau moderator fasilitas).
     */
    public function checkIn(User $user, mixed $reservation = null): bool
    {
        if ($reservation instanceof Reservation && $reservation->canteen_table_id !== null) {
            return $this->canCheckInCanteenTable($user, $reservation);
        }

        if (! $reservation instanceof Reservation && $user->can('canteen.checkin')) {
            return true;
        }

        return $this->owns($user, $reservation) || $user->hasRole('Admin') || $this->canModerate($user, $reservation);
    }

    /**
     * Ubah jadwal reservasi yang masih pending (reschedule).
     *
     * Hanya pemilik reservasi; manager tidak diberi jalur ini dan dapat
     * memakai force-cancel lewat jalur yang ada.
     */
    public function reschedule(User $user, mixed $reservation = null): bool
    {
        return $this->owns($user, $reservation);
    }

    /**
     * Selesaikan reservasi yang sedang dipakai lebih awal (early checkout).
     *
     * Berbeda dengan check-in, penyelesaian bersifat melepas sehingga pemilik
     * reservasi meja kantin boleh menyelesaikan sendiri. Reservasi ruangan
     * memakai aturan pemilik, Admin, atau moderator fasilitas.
     */
    public function complete(User $user, mixed $reservation = null): bool
    {
        if ($reservation instanceof Reservation && $reservation->canteen_table_id !== null) {
            return $this->owns($user, $reservation) || $this->canCheckInCanteenTable($user, $reservation);
        }

        return $this->owns($user, $reservation) || $user->hasRole('Admin') || $this->canModerate($user, $reservation);
    }

    /**
     * Izin memindai/melihat status validitas booking kantin.
     *
     * Penjaga kantin tetap boleh memindai kode apa pun agar mendapat jawaban
     * `wrong_canteen`, tetapi hanya reservasi di kantinnya yang dianggap sah.
     */
    public function verifyCanteen(User $user, mixed $reservation = null): bool
    {
        if (! $user->can('canteen.verify')) {
            return false;
        }

        if ($user->hasRole('Admin')) {
            return true;
        }

        if (! $reservation instanceof Reservation || $reservation->canteen_table_id === null) {
            return true;
        }

        $canteen = $this->canteenOf($reservation);

        return $canteen instanceof Canteen && $canteen->isStaffedBy($user);
    }

    public function approve(User $user, mixed $reservation = null): bool
    {
        return $this->canModerate($user, $reservation);
    }

    public function reject(User $user, mixed $reservation = null): bool
    {
        return $this->canModerate($user, $reservation);
    }

    /**
     * Tindak lanjut reservasi yang terdampak blackout tanpa mengubah kontrak
     * `cancel()` maupun `forceCancel()` (EC-06 tetap utuh).
     */
    public function resolveBlackoutImpact(User $user, Reservation $reservation): bool
    {
        return $this->canModerate($user, $reservation);
    }

    public function forceCancel(User $user, mixed $reservation = null): bool
    {
        return $user->hasRole('Admin');
    }

    /**
     * Apakah aktor berwenang memoderasi reservasi (Admin atau Manager fasilitas terkait).
     */
    protected function canModerate(User $user, mixed $reservation): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        if (! $user->can('reservation.approve')) {
            return false;
        }

        if (! $reservation instanceof Reservation) {
            return true;
        }

        $facility = $reservation->facility;

        if ($facility === null) {
            return false;
        }

        return $facility->isManageableBy($user);
    }

    /**
     * Apakah aktor berwenang melakukan check-in pada meja kantin reservasi ini.
     */
    protected function canCheckInCanteenTable(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        if (! $user->can('canteen.checkin')) {
            return false;
        }

        $canteen = $this->canteenOf($reservation);

        return $canteen instanceof Canteen && $canteen->isStaffedBy($user);
    }

    /**
     * Kantin pemilik meja pada reservasi kantin.
     */
    protected function canteenOf(Reservation $reservation): ?Canteen
    {
        $table = $reservation->canteenTable;

        return $table?->canteen;
    }

    /**
     * Apakah reservasi dimiliki oleh user tersebut.
     */
    protected function owns(User $user, mixed $reservation): bool
    {
        if (! is_object($reservation)) {
            return false;
        }

        return (int) ($reservation->user_id ?? 0) === (int) $user->id;
    }
}
