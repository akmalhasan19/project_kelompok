<?php

namespace App\Events;

use App\Models\BlackoutDate;
use App\Models\Reservation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Dipicu setelah blackout baru dibuat dan beririsan dengan reservasi aktif
 * yang sudah ada sehingga perlu review/notifikasi (EC-09).
 */
class BlackoutImpactDetected
{
    use Dispatchable, SerializesModels;

    /**
     * @param  Collection<int, Reservation>  $affectedReservations
     */
    public function __construct(
        public BlackoutDate $blackout,
        public Collection $affectedReservations,
    ) {}
}
