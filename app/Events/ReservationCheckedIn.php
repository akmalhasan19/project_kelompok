<?php

namespace App\Events;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dipicu setelah check-in reservasi berhasil dan transaksi committed.
 */
class ReservationCheckedIn
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Reservation $reservation,
        public ?User $actor = null,
    ) {}
}
