<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTimeColumns;
use Carbon\Carbon;
use Database\Factories\TimeSlotFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * @property Carbon|null $start_time
 * @property Carbon|null $end_time
 * @property bool $is_active
 */
#[Fillable(['canteen_id', 'label', 'start_time', 'end_time', 'sort_order', 'is_active'])]
class TimeSlot extends Model
{
    /** @use HasFactory<TimeSlotFactory> */
    use HasFactory, NormalizesTimeColumns;

    /**
     * Status reservasi yang masih memakai slot.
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
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Jam mulai slot sebagai Carbon.
     *
     * @return Attribute<Carbon|null, string|DateTimeInterface|null>
     */
    protected function startTime(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value === null ? null : Carbon::parse($value),
            set: fn (string|DateTimeInterface|null $value): ?string => self::normalizeTimeValue($value),
        );
    }

    /**
     * Jam selesai slot sebagai Carbon.
     *
     * @return Attribute<Carbon|null, string|DateTimeInterface|null>
     */
    protected function endTime(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value === null ? null : Carbon::parse($value),
            set: fn (string|DateTimeInterface|null $value): ?string => self::normalizeTimeValue($value),
        );
    }

    /**
     * Kantin pemilik slot.
     *
     * @return BelongsTo<Canteen, $this>
     */
    public function canteen(): BelongsTo
    {
        return $this->belongsTo(Canteen::class);
    }

    /**
     * Batasi query pada slot aktif.
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Apakah slot masih dipakai reservasi yang menahan slot.
     *
     * Tabel `reservations` baru dibuat pada F05; sebelum itu selalu false.
     */
    public function hasActiveReservations(): bool
    {
        if (! Schema::hasTable('reservations')) {
            return false;
        }

        return DB::table('reservations')
            ->where('time_slot_id', $this->getKey())
            ->whereIn('status', self::ACTIVE_RESERVATION_STATUSES)
            ->exists();
    }
}
