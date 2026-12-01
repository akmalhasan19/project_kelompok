<?php

namespace App\Events;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dipicu setelah reservasi ditolak oleh Manager/Admin dan transaksi committed.
 */
class ReservationRejected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Reservation $reservation,
        public ?User $actor = null,
        public ?string $reason = null,
    ) {}
}
