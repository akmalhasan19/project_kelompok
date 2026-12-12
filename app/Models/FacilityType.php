<?php

namespace App\Models;

use Database\Factories\FacilityTypeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityType extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'booking_strategy',
        'default_buffer_minutes',
        'default_min_duration_minutes',
        'default_max_duration_minutes',
        'default_min_notice_hours',
        'default_max_advance_days',
        'default_weekly_quota',
        'requires_approval',
        'requires_attachment',
        'is_active',
    ];

    /** @use HasFactory<FacilityTypeFactory> */
    use HasFactory;

    public const STRATEGY_INTERVAL = 'interval';

    public const STRATEGY_TABLE_SLOT = 'table_slot';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_buffer_minutes' => 'integer',
            'default_min_duration_minutes' => 'integer',
            'default_max_duration_minutes' => 'integer',
            'default_min_notice_hours' => 'integer',
            'default_max_advance_days' => 'integer',
            'default_weekly_quota' => 'integer',
            'requires_approval' => 'boolean',
            'requires_attachment' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Fasilitas dengan tipe ini.
     *
     * @return HasMany<Facility, $this>
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }

    /**
     * Batasi query pada tipe aktif.
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
