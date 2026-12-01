<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTimeColumns;
use Carbon\Carbon;
use Database\Factories\OperatingHourFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Carbon|null $opens_at
 * @property Carbon|null $closes_at
 * @property bool $is_closed
 * @property int $day_of_week
 */
#[Fillable(['facility_id', 'day_of_week', 'opens_at', 'closes_at', 'is_closed'])]
class OperatingHour extends Model
{
    /** @use HasFactory<OperatingHourFactory> */
    use HasFactory, NormalizesTimeColumns;

    public const DAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
        ];
    }

    /**
     * Fasilitas pemilik jam operasional.
     *
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * Jam buka sebagai Carbon.
     *
     * @return Attribute<Carbon|null, string|DateTimeInterface|null>
     */
    protected function opensAt(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value === null ? null : Carbon::parse($value),
            set: fn (string|DateTimeInterface|null $value): ?string => self::normalizeTimeValue($value),
        );
    }

    /**
     * Jam tutup sebagai Carbon. Nilai <= jam buka berarti overnight.
     *
     * @return Attribute<Carbon|null, string|DateTimeInterface|null>
     */
    protected function closesAt(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value === null ? null : Carbon::parse($value),
            set: fn (string|DateTimeInterface|null $value): ?string => self::normalizeTimeValue($value),
        );
    }

    /**
     * Apakah jam tutup melewati tengah malam.
     */
    public function isOvernight(): bool
    {
        if ($this->is_closed || $this->opens_at === null || $this->closes_at === null) {
            return false;
        }

        return $this->closes_at->format('H:i:s') <= $this->opens_at->format('H:i:s');
    }

    /**
     * Label hari operasional.
     */
    public function dayLabel(): string
    {
        return self::DAYS[$this->day_of_week] ?? (string) $this->day_of_week;
    }

    /**
     * Baris jadwal tujuh hari siap dipakai props Inertia.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function weeklyRows(Facility $facility): array
    {
        $existing = $facility->operatingHours->keyBy('day_of_week');
        $rows = [];

        foreach (self::DAYS as $day => $label) {
            $hour = $existing->get($day);
            $isHour = $hour instanceof self;

            $rows[] = [
                'day_of_week' => $day,
                'day_label' => $label,
                'is_closed' => $isHour ? $hour->is_closed : true,
                'opens_at' => $isHour ? $hour->opens_at?->format('H:i') : null,
                'closes_at' => $isHour ? $hour->closes_at?->format('H:i') : null,
                'is_overnight' => $isHour && $hour->isOvernight(),
            ];
        }

        return $rows;
    }
}
