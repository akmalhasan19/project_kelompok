<?php

namespace App\Events;

use App\Models\Reservation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dipicu setelah reservasi berhasil dibuat dan transaksi committed.
 */
class ReservationCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Reservation $reservation) {}
}
