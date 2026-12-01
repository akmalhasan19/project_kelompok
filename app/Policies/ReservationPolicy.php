<?php

namespace App\Policies;

use App\Enums\ReservationStatus;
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
        return $this->owns($user, $reservation) || $user->can('reservation.approve');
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

    public function checkIn(User $user, mixed $reservation = null): bool
    {
        return $this->owns($user, $reservation) || $user->can('reservation.approve');
    }

    public function approve(User $user, mixed $reservation = null): bool
    {
        return $user->can('reservation.approve');
    }

    public function reject(User $user, mixed $reservation = null): bool
    {
        return $user->can('reservation.approve');
    }

    public function forceCancel(User $user, mixed $reservation = null): bool
    {
        return $user->hasRole('Admin');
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
