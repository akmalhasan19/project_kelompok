<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Klaim unik kombinasi meja, slot, dan tanggal layanan.
 */
#[Fillable(['reservation_id', 'canteen_table_id', 'time_slot_id', 'service_date', 'released_at'])]
class SlotClaim extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'released_at' => 'datetime',
        ];
    }

    /**
     * Reservasi pemilik klaim.
     *
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Meja yang diklaim.
     *
     * @return BelongsTo<CanteenTable, $this>
     */
    public function canteenTable(): BelongsTo
    {
        return $this->belongsTo(CanteenTable::class);
    }

    /**
     * Slot waktu yang diklaim.
     *
     * @return BelongsTo<TimeSlot, $this>
     */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /**
     * Klaim yang belum dilepas.
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('released_at');
    }
}
