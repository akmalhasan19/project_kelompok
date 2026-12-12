<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTimeColumns;
use Carbon\Carbon;
use Database\Factories\CanteenFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Carbon|null $open_time
 * @property Carbon|null $close_time
 * @property bool $is_active
 */
class Canteen extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'location',
        'open_time',
        'close_time',
        'is_active',
        'no_show_grace_minutes',
        'auto_release_before_minutes',
    ];

    /** @use HasFactory<CanteenFactory> */
    use HasFactory, NormalizesTimeColumns;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'no_show_grace_minutes' => 'integer',
            'auto_release_before_minutes' => 'integer',
        ];
    }

    /**
     * Jam buka kantin sebagai Carbon.
     *
     * @return Attribute<Carbon|null, string|DateTimeInterface|null>
     */
    protected function openTime(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value === null ? null : Carbon::parse($value),
            set: fn (string|DateTimeInterface|null $value): ?string => self::normalizeTimeValue($value),
        );
    }

    /**
     * Jam tutup kantin sebagai Carbon.
     *
     * @return Attribute<Carbon|null, string|DateTimeInterface|null>
     */
    protected function closeTime(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value === null ? null : Carbon::parse($value),
            set: fn (string|DateTimeInterface|null $value): ?string => self::normalizeTimeValue($value),
        );
    }

    /**
     * Meja yang tersedia pada kantin ini.
     *
     * @return HasMany<CanteenTable, $this>
     */
    public function tables(): HasMany
    {
        return $this->hasMany(CanteenTable::class)->orderBy('code');
    }

    /**
     * Jadwal tutup/libur kantin.
     *
     * @return HasMany<CanteenBlackout, $this>
     */
    public function blackouts(): HasMany
    {
        return $this->hasMany(CanteenBlackout::class)->orderBy('starts_at');
    }

    /**
     * Slot waktu tetap milik kantin.
     *
     * @return HasMany<TimeSlot, $this>
     */
    public function timeSlots(): HasMany
    {
        return $this->hasMany(TimeSlot::class)->orderBy('sort_order');
    }

    /**
     * Batasi query pada kantin aktif.
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Penjaga kantin yang ditugaskan pada kantin ini.
     *
     * @return BelongsToMany<User, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'canteen_user')->withTimestamps();
    }

    /**
     * Apakah user ditugaskan sebagai penjaga pada kantin ini.
     */
    public function isStaffedBy(User $user): bool
    {
        if ($this->relationLoaded('staff')) {
            return $this->staff->contains('id', $user->getKey());
        }

        return $this->staff()
            ->where('users.id', $user->getKey())
            ->exists();
    }

    /**
     * Label jam operasional, mis. `10:00 – 15:00`.
     */
    public function operatingHoursLabel(): string
    {
        return ($this->open_time?->format('H:i') ?? '—').' – '.($this->close_time?->format('H:i') ?? '—');
    }
}
