<?php

namespace App\Events;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dipicu setelah reservasi berhasil dibatalkan dan transaksi committed.
 */
class ReservationCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Reservation $reservation,
        public ?User $actor = null,
        public ?string $reason = null,
    ) {}
}
