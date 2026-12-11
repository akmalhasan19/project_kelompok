<?php

namespace App\Services\Availability;

use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Konteks satu permintaan ketersediaan yang sudah dinormalisasi.
 *
 * Tanggal layanan disimpan sebagai awal hari waktu lokal kampus, sedangkan
 * `starts_at`/`ends_at` selalu instan UTC agar aman dibandingkan di database.
 */
final class AvailabilityContext
{
    public function __construct(
        public readonly string $resourceType,
        public readonly Model $resource,
        public readonly CarbonImmutable $serviceDate,
        public readonly BookingRulesDto $rules,
        public readonly int $participantCount = 1,
        public readonly ?CarbonImmutable $startsAt = null,
        public readonly ?CarbonImmutable $endsAt = null,
        public readonly ?TimeSlot $timeSlot = null,
        public readonly ?User $user = null,
        public readonly ?CarbonImmutable $now = null,
        public readonly ?int $ignoreReservationId = null,
    ) {}

    /**
     * Buat konteks dari input mentah (tanggal atau datetime dengan offset).
     */
    public static function make(
        string $resourceType,
        Model $resource,
        string $date,
        BookingRulesDto $rules,
        int $participantCount = 1,
        ?User $user = null,
        ?CarbonInterface $now = null,
    ): self {
        $timezone = $rules->timezone !== '' ? $rules->timezone : 'Asia/Jakarta';

        return new self(
            resourceType: $resourceType,
            resource: $resource,
            serviceDate: self::normalizeDate($date, $timezone),
            rules: $rules,
            participantCount: $participantCount,
            user: $user,
            now: $now === null ? null : CarbonImmutable::instance($now)->utc(),
        );
    }

    /**
     * Normalisasi input tanggal menjadi awal hari pada timezone lokal.
     */
    public static function normalizeDate(string $value, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse($value, $timezone)
            ->setTimezone($timezone)
            ->startOfDay();
    }

    /**
     * Timezone aturan operasional.
     */
    public function timezone(): string
    {
        return $this->rules->timezone !== '' ? $this->rules->timezone : 'Asia/Jakarta';
    }

    /**
     * Instan "sekarang" dalam UTC, dapat di-override untuk test.
     */
    public function nowInstant(): CarbonImmutable
    {
        return $this->now ?? CarbonImmutable::now($this->timezone())->utc();
    }

    /**
     * Gabungkan tanggal layanan dengan jam lokal (string `H:i` atau Carbon).
     */
    public function atLocalTime(string|CarbonInterface $time): CarbonImmutable
    {
        $base = $this->serviceDate->setTimezone($this->timezone());

        if ($time instanceof CarbonInterface) {
            $time = $time->format('H:i:s');
        }

        [$hour, $minute, $second] = array_pad(array_map('intval', explode(':', $time)), 3, 0);

        return $base->setTime($hour, $minute, $second);
    }

    /**
     * Konversi waktu lokal menjadi instan UTC.
     */
    public function toUtc(CarbonInterface $local): CarbonImmutable
    {
        return CarbonImmutable::instance($local)->utc();
    }

    /**
     * Tanggal layanan lokal dalam format `Y-m-d`.
     */
    public function serviceDateString(): string
    {
        return $this->serviceDate->toDateString();
    }

    /**
     * Salinan konteks dengan interval booking tertentu.
     */
    public function withSchedule(CarbonInterface $startsAt, CarbonInterface $endsAt): self
    {
        return new self(
            resourceType: $this->resourceType,
            resource: $this->resource,
            serviceDate: $this->serviceDate,
            rules: $this->rules,
            participantCount: $this->participantCount,
            startsAt: CarbonImmutable::instance($startsAt)->utc(),
            endsAt: CarbonImmutable::instance($endsAt)->utc(),
            timeSlot: $this->timeSlot,
            user: $this->user,
            now: $this->now,
            ignoreReservationId: $this->ignoreReservationId,
        );
    }

    /**
     * Salinan konteks dengan slot waktu kantin tertentu.
     */
    public function withTimeSlot(?TimeSlot $timeSlot): self
    {
        return new self(
            resourceType: $this->resourceType,
            resource: $this->resource,
            serviceDate: $this->serviceDate,
            rules: $this->rules,
            participantCount: $this->participantCount,
            startsAt: $this->startsAt,
            endsAt: $this->endsAt,
            timeSlot: $timeSlot,
            user: $this->user,
            now: $this->now,
            ignoreReservationId: $this->ignoreReservationId,
        );
    }
}
