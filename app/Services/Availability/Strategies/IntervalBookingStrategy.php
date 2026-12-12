<?php

namespace App\Services\Availability\Strategies;

use App\Models\Facility;
use App\Models\OperatingHour;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\AvailabilityStrategy;
use App\Services\Booking\NoShowPolicyService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Strategy ketersediaan ruangan berbasis interval waktu.
 */
class IntervalBookingStrategy implements AvailabilityStrategy
{
    /**
     * Kelipatan grid kandidat slot pada UI, dalam menit.
     */
    private const SLOT_STEP_MINUTES = 30;

    /**
     * Batas kandidat slot per hari agar tidak pernah berputar tanpa henti.
     */
    private const MAX_SLOTS = 96;

    public function __construct(
        private readonly RoomAvailabilityQuery $reservations,
        private readonly ?NoShowPolicyService $noShowPolicy = null,
    ) {}

    /**
     * @return array{available: bool, reason: string|null}
     */
    public function evaluate(AvailabilityContext $context, bool $enforceDurationLimits = true): array
    {
        $facility = $context->resource;

        if (! $facility instanceof Facility) {
            return $this->unavailable('Fasilitas tidak valid.');
        }

        if (! $facility->is_active || $facility->trashed()) {
            return $this->unavailable('Fasilitas tidak aktif.');
        }

        if ($context->user !== null) {
            $noShowStatus = ($this->noShowPolicy ?? app(NoShowPolicyService::class))
                ->evaluate($context->user, $context->nowInstant());

            if ($noShowStatus['is_restricted']) {
                return $this->unavailable(
                    $noShowStatus['restriction_reason'] ?? 'Anda sedang dibatasi membuat reservasi baru.',
                );
            }
        }

        if ($context->startsAt === null || $context->endsAt === null) {
            return $this->unavailable('Waktu mulai dan selesai wajib diisi.');
        }

        if ($context->endsAt->lessThanOrEqualTo($context->startsAt)) {
            return $this->unavailable('Waktu selesai harus setelah waktu mulai.');
        }

        if ($context->participantCount < 1) {
            return $this->unavailable('Jumlah peserta minimal 1 orang.');
        }

        $rules = $context->rules;

        $minParticipants = $rules->minParticipants();

        if ($context->participantCount < $minParticipants) {
            return $this->unavailable(sprintf(
                'Jumlah peserta minimal %d orang (20%% dari kapasitas fasilitas %d orang).',
                $minParticipants,
                $rules->capacity,
            ));
        }

        if ($context->participantCount > $rules->capacity) {
            return $this->unavailable(sprintf(
                'Jumlah peserta melebihi kapasitas fasilitas (%d orang).',
                $rules->capacity,
            ));
        }

        $duration = (int) $context->startsAt->diffInMinutes($context->endsAt);

        // Batas durasi hanya berlaku untuk keseluruhan booking yang diajukan,
        // bukan per blok grid 30 menit pada tampilan ketersediaan.
        if ($enforceDurationLimits) {
            if ($duration < $rules->minDurationMinutes) {
                return $this->unavailable(sprintf(
                    'Durasi minimal penggunaan adalah %d menit.',
                    $rules->minDurationMinutes,
                ));
            }

            if ($rules->maxDurationMinutes > 0 && $duration > $rules->maxDurationMinutes) {
                return $this->unavailable(sprintf(
                    'Durasi maksimal penggunaan adalah %d menit.',
                    $rules->maxDurationMinutes,
                ));
            }
        }

        $now = $context->nowInstant();

        if ($context->startsAt->lessThan($now->addHours($rules->minNoticeHours))) {
            return $this->unavailable(sprintf(
                'Booking harus diajukan minimal %d jam sebelum waktu mulai.',
                $rules->minNoticeHours,
            ));
        }

        if ($rules->maxAdvanceDays > 0 && $context->startsAt->greaterThan($now->addDays($rules->maxAdvanceDays))) {
            return $this->unavailable(sprintf(
                'Booking maksimal %d hari ke depan.',
                $rules->maxAdvanceDays,
            ));
        }

        if (! $this->withinOperatingHours($facility, $context)) {
            return $this->unavailable('Waktu yang dipilih di luar jam operasional fasilitas.');
        }

        if ($this->reservations->blackoutCount($facility, $context->startsAt, $context->endsAt) > 0) {
            return $this->unavailable('Fasilitas diblokir (blackout) pada waktu tersebut.');
        }

        if ($this->reservations->conflictCount(
            $facility,
            $context->startsAt,
            $context->endsAt,
            $rules->bufferMinutes,
            $context->ignoreReservationId,
        ) > 0) {
            return $this->unavailable('Slot sudah dipakai reservasi lain pada waktu tersebut.');
        }

        if ($this->quotaReached($context, $facility)) {
            return $this->unavailable(sprintf(
                'Kuota reservasi mingguan (%d) untuk fasilitas ini sudah tercapai.',
                $rules->weeklyQuota,
            ));
        }

        return ['available' => true, 'reason' => null];
    }

    public function isAvailable(AvailabilityContext $context): bool
    {
        return $this->evaluate($context)['available'];
    }

    public function explainUnavailable(AvailabilityContext $context): ?string
    {
        return $this->evaluate($context)['reason'];
    }

    /**
     * @return array<int, array{
     *     start: string,
     *     end: string,
     *     local_start: string,
     *     local_end: string,
     *     available: bool,
     *     reason: string|null
     * }>
     */
    public function availability(AvailabilityContext $context): array
    {
        $facility = $context->resource;

        if (! $facility instanceof Facility) {
            return [];
        }

        $facility->loadMissing('operatingHours');

        $day = $context->serviceDate->setTimezone($context->timezone());
        $hour = $facility->operatingHours->firstWhere('day_of_week', $day->dayOfWeek);

        if (! $hour instanceof OperatingHour || $hour->is_closed
            || $hour->opens_at === null || $hour->closes_at === null) {
            return [];
        }

        // Grid selalu terdiri dari blok 30 menit yang dapat diklik pengguna
        // untuk menambah/mengurangi durasi booking; durasi minimal dan
        // maksimal booking diterapkan pada interval keseluruhan saat submit.
        $duration = self::SLOT_STEP_MINUTES;
        $cursor = $context->atLocalTime($hour->opens_at);
        $closes = $context->atLocalTime($hour->closes_at);

        if ($closes->lessThanOrEqualTo($cursor)) {
            $closes = $closes->addDay();
        }

        $slots = [];
        $guard = 0;

        while ($cursor->addMinutes($duration)->lessThanOrEqualTo($closes) && $guard < self::MAX_SLOTS) {
            $guard++;

            $slotEnd = $cursor->addMinutes($duration);
            $evaluation = $this->evaluate($context->withSchedule(
                $context->toUtc($cursor),
                $context->toUtc($slotEnd),
            ), enforceDurationLimits: false);

            $slots[] = [
                'start' => $context->toUtc($cursor)->toIso8601String(),
                'end' => $context->toUtc($slotEnd)->toIso8601String(),
                'local_start' => $cursor->format('H:i'),
                'local_end' => $slotEnd->format('H:i'),
                'available' => $evaluation['available'],
                'reason' => $evaluation['reason'],
            ];

            $cursor = $cursor->addMinutes(self::SLOT_STEP_MINUTES);
        }

        return $slots;
    }

    /**
     * Apakah seluruh interval tercakup jam operasional hari terkait.
     */
    private function withinOperatingHours(Facility $facility, AvailabilityContext $context): bool
    {
        $facility->loadMissing('operatingHours');

        $hours = $facility->operatingHours->keyBy('day_of_week');

        if ($hours->isEmpty()) {
            return true;
        }

        if ($context->startsAt === null || $context->endsAt === null) {
            return false;
        }

        $timezone = $context->timezone();
        $start = $context->startsAt->setTimezone($timezone);
        $end = $context->endsAt->setTimezone($timezone);
        $remaining = $start;
        $guard = 0;

        while ($remaining->lessThan($end) && $guard < 14) {
            $guard++;
            $day = $remaining->startOfDay();
            $hour = $hours->get($day->dayOfWeek);

            if (! $hour instanceof OperatingHour || $hour->is_closed
                || $hour->opens_at === null || $hour->closes_at === null) {
                return false;
            }

            $opens = $this->combineTime($day, $hour->opens_at);
            $closes = $this->combineTime($day, $hour->closes_at);

            if ($closes->lessThanOrEqualTo($opens)) {
                $closes = $closes->addDay();
            }

            if ($remaining->lessThan($opens)) {
                $previousDay = $day->subDay();
                $previous = $hours->get($previousDay->dayOfWeek);

                if (! $previous instanceof OperatingHour || $previous->is_closed
                    || $previous->opens_at === null || $previous->closes_at === null) {
                    return false;
                }

                $previousCloses = $this->combineTime($previousDay, $previous->closes_at);

                if ($previousCloses->lessThanOrEqualTo($this->combineTime($previousDay, $previous->opens_at))) {
                    $previousCloses = $previousCloses->addDay();
                }

                if ($remaining->greaterThanOrEqualTo($previousCloses)) {
                    return false;
                }

                $remaining = $previousCloses;

                continue;
            }

            if ($remaining->greaterThanOrEqualTo($closes)) {
                return false;
            }

            $remaining = $closes;
        }

        return $remaining->greaterThanOrEqualTo($end);
    }

    /**
     * Gabungkan hari lokal dengan jam operasional.
     */
    private function combineTime(CarbonImmutable $day, CarbonInterface $time): CarbonImmutable
    {
        return $day->setTime(
            (int) $time->format('H'),
            (int) $time->format('i'),
            (int) $time->format('s'),
        );
    }

    /**
     * Apakah kuota mingguan user untuk fasilitas ini sudah habis.
     */
    private function quotaReached(AvailabilityContext $context, Facility $facility): bool
    {
        $user = $context->user;

        if ($user === null || $context->rules->weeklyQuota < 1) {
            return false;
        }

        $weekStart = $context->serviceDate->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addWeek();

        $count = $this->reservations->activeCountForUser(
            $user,
            $facility,
            $weekStart->utc(),
            $weekEnd->utc(),
            $context->ignoreReservationId,
        );

        return $count >= $context->rules->weeklyQuota;
    }

    /**
     * @return array{available: false, reason: string}
     */
    private function unavailable(string $reason): array
    {
        return ['available' => false, 'reason' => $reason];
    }
}
