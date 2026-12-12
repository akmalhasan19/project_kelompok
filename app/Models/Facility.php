<?php

namespace App\Models;

use App\Enums\FacilityAmenity;
use App\Services\Availability\BookingRulesDto;
use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Facility extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'building_id',
        'facility_type_id',
        'code',
        'name',
        'description',
        'amenities',
        'capacity',
        'buffer_minutes',
        'min_duration_minutes',
        'max_duration_minutes',
        'min_notice_hours',
        'max_advance_days',
        'weekly_quota',
        'requires_approval',
        'requires_attachment',
        'is_active',
    ];

    /** @use HasFactory<FacilityFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amenities' => 'array',
            'capacity' => 'integer',
            'buffer_minutes' => 'integer',
            'min_duration_minutes' => 'integer',
            'max_duration_minutes' => 'integer',
            'min_notice_hours' => 'integer',
            'max_advance_days' => 'integer',
            'weekly_quota' => 'integer',
            'requires_approval' => 'boolean',
            'requires_attachment' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Gedung tempat fasilitas berada.
     *
     * @return BelongsTo<Building, $this>
     */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    /**
     * Tipe fasilitas beserta aturan default-nya.
     *
     * @return BelongsTo<FacilityType, $this>
     */
    public function facilityType(): BelongsTo
    {
        return $this->belongsTo(FacilityType::class);
    }

    /**
     * Galeri gambar fasilitas.
     *
     * @return HasMany<FacilityImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(FacilityImage::class)->orderBy('sort_order');
    }

    /**
     * Gambar cover fasilitas.
     *
     * @return HasOne<FacilityImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(FacilityImage::class)->where('is_cover', true);
    }

    /**
     * Jam operasional mingguan.
     *
     * @return HasMany<OperatingHour, $this>
     */
    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class)->orderBy('day_of_week');
    }

    /**
     * Periode blackout fasilitas.
     *
     * @return HasMany<BlackoutDate, $this>
     */
    public function blackouts(): HasMany
    {
        return $this->hasMany(BlackoutDate::class)->orderBy('starts_at');
    }

    /**
     * Manager yang ditugaskan mengelola fasilitas ini.
     *
     * @return BelongsToMany<User, $this>
     */
    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'facility_user')->withTimestamps();
    }

    /**
     * Batasi query pada fasilitas aktif.
     *
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Batasi query pada fasilitas yang boleh dikelola oleh user.
     *
     * @param  Builder<static>  $query
     */
    public function scopeManageableBy(Builder $query, User $user): void
    {
        if ($user->hasRole('Admin')) {
            return;
        }

        $query->whereHas('managers', static function (Builder $builder) use ($user): void {
            $builder->where('users.id', $user->getKey());
        });
    }

    /**
     * Gabungkan aturan tipe fasilitas dengan override pada fasilitas.
     *
     * @return array<string, int|bool|string>
     */
    public function resolvedRules(): array
    {
        $type = $this->facilityType;

        $defaults = $type instanceof FacilityType
            ? [
                'buffer_minutes' => $type->default_buffer_minutes,
                'min_duration_minutes' => $type->default_min_duration_minutes,
                'max_duration_minutes' => $type->default_max_duration_minutes,
                'min_notice_hours' => $type->default_min_notice_hours,
                'max_advance_days' => $type->default_max_advance_days,
                'weekly_quota' => $type->default_weekly_quota,
                'requires_approval' => $type->requires_approval,
                'requires_attachment' => (bool) ($type->requires_attachment ?? false),
            ]
            : [
                'buffer_minutes' => 0,
                'min_duration_minutes' => 30,
                'max_duration_minutes' => 240,
                'min_notice_hours' => 2,
                'max_advance_days' => 14,
                'weekly_quota' => 3,
                'requires_approval' => true,
                'requires_attachment' => false,
            ];

        return [
            'buffer_minutes' => $this->buffer_minutes ?? $defaults['buffer_minutes'],
            'min_duration_minutes' => $this->min_duration_minutes ?? $defaults['min_duration_minutes'],
            'max_duration_minutes' => $this->max_duration_minutes ?? $defaults['max_duration_minutes'],
            'min_notice_hours' => $this->min_notice_hours ?? $defaults['min_notice_hours'],
            'max_advance_days' => $this->max_advance_days ?? $defaults['max_advance_days'],
            'weekly_quota' => $this->weekly_quota ?? $defaults['weekly_quota'],
            'requires_approval' => $this->requires_approval ?? $defaults['requires_approval'],
            'requires_attachment' => $this->requires_attachment ?? $defaults['requires_attachment'],
            'min_participants' => BookingRulesDto::minParticipantsForCapacity((int) $this->capacity),
            'timezone' => (string) config('app.timezone'),
        ];
    }

    /**
     * Apakah user boleh mengelola kalender/blackout fasilitas ini.
     *
     * Admin selalu boleh. Manager dibatasi lewat pivot `facility_user`
     * yang ditambahkan pada F07; selama pivot belum ada, Manager ditolak.
     */
    public function isManageableBy(User $user): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        if (! $user->can('facility.manage')) {
            return false;
        }

        if (! Schema::hasTable('facility_user')) {
            return false;
        }

        return DB::table('facility_user')
            ->where('facility_id', $this->getKey())
            ->where('user_id', $user->getKey())
            ->exists();
    }

    /**
     * Daftar amenitas terstruktur yang terurut sesuai preset Enum.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function amenityItems(): array
    {
        /** @var mixed $raw */
        $raw = $this->getAttribute('amenities');

        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $lookup = array_flip(array_filter($raw, 'is_string'));
        $items = [];

        foreach (FacilityAmenity::cases() as $amenity) {
            if (isset($lookup[$amenity->value])) {
                $items[] = [
                    'value' => $amenity->value,
                    'label' => $amenity->label(),
                ];
            }
        }

        return $items;
    }
}
