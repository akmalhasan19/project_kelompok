<?php

namespace App\Services\Availability;

/**
 * Aturan booking yang sudah digabung dari tipe fasilitas dan override fasilitas.
 */
final class BookingRulesDto
{
    public function __construct(
        public readonly int $bufferMinutes,
        public readonly int $minDurationMinutes,
        public readonly int $maxDurationMinutes,
        public readonly int $minNoticeHours,
        public readonly int $maxAdvanceDays,
        public readonly int $weeklyQuota,
        public readonly int $capacity,
        public readonly bool $requiresApproval,
        public readonly string $timezone,
    ) {}

    /**
     * Bangun DTO dari array aturan mentah dengan normalisasi nilai negatif.
     *
     * @param  array<string, mixed>  $rules
     */
    public static function fromArray(array $rules): self
    {
        return new self(
            bufferMinutes: self::nonNegative($rules['buffer_minutes'] ?? 0),
            minDurationMinutes: self::nonNegative($rules['min_duration_minutes'] ?? 30),
            maxDurationMinutes: self::nonNegative($rules['max_duration_minutes'] ?? 240),
            minNoticeHours: self::nonNegative($rules['min_notice_hours'] ?? 2),
            maxAdvanceDays: self::nonNegative($rules['max_advance_days'] ?? 14),
            weeklyQuota: self::nonNegative($rules['weekly_quota'] ?? 3),
            capacity: self::nonNegative($rules['capacity'] ?? 0),
            requiresApproval: (bool) ($rules['requires_approval'] ?? true),
            timezone: (string) ($rules['timezone'] ?? config('app.timezone')),
        );
    }

    /**
     * Payload aturan untuk response JSON atau props Inertia.
     *
     * @return array<string, int|bool|string>
     */
    public function toArray(): array
    {
        return [
            'buffer_minutes' => $this->bufferMinutes,
            'min_duration_minutes' => $this->minDurationMinutes,
            'max_duration_minutes' => $this->maxDurationMinutes,
            'min_notice_hours' => $this->minNoticeHours,
            'max_advance_days' => $this->maxAdvanceDays,
            'weekly_quota' => $this->weeklyQuota,
            'capacity' => $this->capacity,
            'requires_approval' => $this->requiresApproval,
            'timezone' => $this->timezone,
        ];
    }

    /**
     * Pastikan nilai numerik tidak negatif.
     */
    public static function nonNegative(mixed $value): int
    {
        return max(0, (int) $value);
    }
}
