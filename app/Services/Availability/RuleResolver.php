<?php

namespace App\Services\Availability;

use App\Models\CanteenTable;
use App\Models\Facility;
use App\Services\CatalogCacheService;

/**
 * Menggabungkan aturan default tipe fasilitas dengan override pada fasilitas.
 */
class RuleResolver
{
    public function __construct(
        private readonly ?CatalogCacheService $catalogCache = null,
    ) {}

    /**
     * Resolve aturan booking efektif untuk sebuah fasilitas.
     *
     * Override pada `facilities` selalu menang atas default pada `facility_types`.
     * Nilai negatif dinormalisasi menjadi nol.
     */
    public function forFacility(Facility $facility): BookingRulesDto
    {
        $resolve = static function () use ($facility): BookingRulesDto {
            $facility->loadMissing('facilityType');

            $type = $facility->facilityType;

            return new BookingRulesDto(
                bufferMinutes: BookingRulesDto::nonNegative(
                    $facility->buffer_minutes ?? $type->default_buffer_minutes
                ),
                minDurationMinutes: BookingRulesDto::nonNegative(
                    $facility->min_duration_minutes ?? $type->default_min_duration_minutes
                ),
                maxDurationMinutes: BookingRulesDto::nonNegative(
                    $facility->max_duration_minutes ?? $type->default_max_duration_minutes
                ),
                minNoticeHours: BookingRulesDto::nonNegative(
                    $facility->min_notice_hours ?? $type->default_min_notice_hours
                ),
                maxAdvanceDays: BookingRulesDto::nonNegative(
                    $facility->max_advance_days ?? $type->default_max_advance_days
                ),
                weeklyQuota: BookingRulesDto::nonNegative(
                    $facility->weekly_quota ?? $type->default_weekly_quota
                ),
                capacity: BookingRulesDto::nonNegative($facility->capacity),
                requiresApproval: $facility->requires_approval ?? (bool) $type->requires_approval,
                timezone: (string) config('app.timezone'),
                requiresAttachment: $facility->requires_attachment ?? (bool) $type->requires_attachment,
            );
        };

        if ($this->catalogCache !== null && $facility->exists && $facility->getKey() !== null) {
            return $this->catalogCache->rememberFacilityRules($facility, $resolve);
        }

        return $resolve();
    }

    /**
     * Aturan meja kantin: auto-approve, kapasitas kursi, tanpa kuota.
     */
    public function forCanteenTable(CanteenTable $table): BookingRulesDto
    {
        $slotMinutes = 30;

        return new BookingRulesDto(
            bufferMinutes: 0,
            minDurationMinutes: $slotMinutes,
            maxDurationMinutes: $slotMinutes,
            minNoticeHours: 0,
            maxAdvanceDays: 0,
            weeklyQuota: 0,
            capacity: BookingRulesDto::nonNegative($table->seat_count),
            requiresApproval: false,
            timezone: (string) config('app.timezone'),
            requiresAttachment: false,
        );
    }
}
