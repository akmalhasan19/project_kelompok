<?php

namespace App\Events;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dipicu setelah reservasi disetujui oleh Manager/Admin dan transaksi committed.
 */
class ReservationApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Reservation $reservation,
        public ?User $actor = null,
        public ?string $notes = null,
    ) {}
}
