<?php

namespace App\Models;

use Database\Factories\CanteenTableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Fillable(['canteen_id', 'code', 'seat_count', 'zone', 'is_active'])]
class CanteenTable extends Model
{
    /** @use HasFactory<CanteenTableFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Status reservasi yang masih menahan meja.
     *
     * @var array<int, string>
     */
    private const ACTIVE_RESERVATION_STATUSES = ['pending', 'approved', 'checked_in'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seat_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Kantin pemilik meja.
     *
     * @return BelongsTo<Canteen, $this>
     */
    public function canteen(): BelongsTo
    {
        return $this->belongsTo(Canteen::class);
    }

    /**
     * Batasi query pada meja aktif.
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Apakah meja masih dipakai reservasi yang menahan slot.
     *
     * Tabel `reservations` baru dibuat pada F05; sebelum itu selalu false.
     */
    public function hasActiveReservations(): bool
    {
        if (! Schema::hasTable('reservations')) {
            return false;
        }

        return DB::table('reservations')
            ->where('canteen_table_id', $this->getKey())
            ->whereIn('status', self::ACTIVE_RESERVATION_STATUSES)
            ->exists();
    }
}
