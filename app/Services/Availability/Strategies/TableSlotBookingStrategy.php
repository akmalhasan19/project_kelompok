<?php

namespace App\Services\Availability\Strategies;

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\AvailabilityStrategy;
use App\Services\Booking\NoShowPolicyService;
use App\Services\CanteenBlackoutService;

/**
 * Strategy ketersediaan meja kantin berbasis slot waktu tetap.
 */
class TableSlotBookingStrategy implements AvailabilityStrategy
{
    public function __construct(
        private readonly SlotAvailabilityQuery $slots,
        private readonly CanteenBlackoutService $canteenBlackouts,
        private readonly ?NoShowPolicyService $noShowPolicy = null,
    ) {}

    /**
     * @return array{available: bool, reason: string|null}
     */
    public function evaluate(AvailabilityContext $context): array
    {
        $table = $context->resource;

        if (! $table instanceof CanteenTable) {
            return $this->unavailable('Meja kantin tidak valid.');
        }

        if (! $table->is_active || $table->trashed()) {
            return $this->unavailable('Meja tidak aktif.');
        }

        $table->loadMissing('canteen.blackouts');
        $canteen = $table->canteen;

        if (! $canteen instanceof Canteen || ! $canteen->is_active) {
            return $this->unavailable('Kantin tidak aktif.');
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

        $slot = $context->timeSlot;

        if (! $slot instanceof TimeSlot || ! $slot->is_active
            || (int) $slot->canteen_id !== (int) $canteen->getKey()) {
            return $this->unavailable('Slot waktu tidak tersedia.');
        }

        if ($context->participantCount < 1) {
            return $this->unavailable('Jumlah peserta minimal 1 orang.');
        }

        if ($context->participantCount > $table->seat_count) {
            return $this->unavailable(sprintf(
                'Jumlah peserta melebihi kapasitas meja (%d kursi).',
                $table->seat_count,
            ));
        }

        if ($slot->start_time === null || $slot->end_time === null) {
            return $this->unavailable('Slot waktu tidak lengkap.');
        }

        if (! $this->withinCanteenHours($canteen, $slot)) {
            return $this->unavailable('Slot di luar jam operasional kantin.');
        }

        $start = $context->atLocalTime($slot->start_time);
        $end = $context->atLocalTime($slot->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        if ($this->canteenBlackouts->hasOverlap(
            $canteen,
            $context->toUtc($start),
            $context->toUtc($end),
        )) {
            return $this->unavailable('Kantin tutup sementara (blackout) pada jadwal tersebut.');
        }

        if ($context->rules->minNoticeHours > 0
            && $context->toUtc($start)->lessThan($context->nowInstant()->addHours($context->rules->minNoticeHours))) {
            return $this->unavailable(sprintf(
                'Slot harus dipesan minimal %d jam sebelum waktu mulai.',
                $context->rules->minNoticeHours,
            ));
        }

        if ($this->slots->isSlotTaken($table, $slot, $context->serviceDateString())) {
            return $this->unavailable('Slot pada meja ini sudah dipesan.');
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
     *     time_slot_id: int,
     *     label: string,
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
        $table = $context->resource;

        if (! $table instanceof CanteenTable) {
            return [];
        }

        $table->loadMissing('canteen.timeSlots');
        $canteen = $table->canteen;

        if (! $canteen instanceof Canteen) {
            return [];
        }

        $slots = [];

        foreach ($canteen->timeSlots->where('is_active', true) as $slot) {
            if ($slot->start_time === null || $slot->end_time === null) {
                continue;
            }

            $start = $context->atLocalTime($slot->start_time);
            $end = $context->atLocalTime($slot->end_time);

            if ($end->lessThanOrEqualTo($start)) {
                $end = $end->addDay();
            }

            $evaluation = $this->evaluate(
                $context->withTimeSlot($slot)->withSchedule(
                    $context->toUtc($start),
                    $context->toUtc($end),
                ),
            );

            $slots[] = [
                'time_slot_id' => (int) $slot->getKey(),
                'label' => $slot->label,
                'start' => $context->toUtc($start)->toIso8601String(),
                'end' => $context->toUtc($end)->toIso8601String(),
                'local_start' => $start->format('H:i'),
                'local_end' => $end->format('H:i'),
                'available' => $evaluation['available'],
                'reason' => $evaluation['reason'],
            ];
        }

        return $slots;
    }

    /**
     * Apakah slot berada di dalam jam buka kantin.
     */
    private function withinCanteenHours(Canteen $canteen, TimeSlot $slot): bool
    {
        if ($canteen->open_time === null || $canteen->close_time === null
            || $slot->start_time === null || $slot->end_time === null) {
            return true;
        }

        $opens = $canteen->open_time->format('H:i:s');
        $closes = $canteen->close_time->format('H:i:s');
        $start = $slot->start_time->format('H:i:s');
        $end = $slot->end_time->format('H:i:s');

        if ($closes <= $opens) {
            return $start >= $opens || $end <= $closes;
        }

        return $start >= $opens && $end <= $closes;
    }

    /**
     * @return array{available: false, reason: string}
     */
    private function unavailable(string $reason): array
    {
        return ['available' => false, 'reason' => $reason];
    }
}
