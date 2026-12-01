<?php

namespace App\Services\Availability;

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\User;
use App\Services\Availability\Strategies\IntervalBookingStrategy;
use App\Services\Availability\Strategies\SlotAvailabilityQuery;
use App\Services\Availability\Strategies\TableSlotBookingStrategy;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Fasad tunggal ketersediaan: memilih strategy sesuai tipe resource.
 */
class AvailabilityService
{
    public function __construct(
        private readonly RuleResolver $ruleResolver,
        private readonly IntervalBookingStrategy $intervalStrategy,
        private readonly TableSlotBookingStrategy $tableSlotStrategy,
        private readonly SlotAvailabilityQuery $slotQueries,
    ) {}

    /**
     * Ketersediaan ruangan berbasis interval untuk satu tanggal layanan.
     *
     * @return array{
     *     resource_type: string,
     *     resource_id: int,
     *     service_date: string,
     *     timezone: string,
     *     requires_approval: bool,
     *     slots: array<int, array{
     *         start: string,
     *         end: string,
     *         local_start: string,
     *         local_end: string,
     *         available: bool,
     *         reason: string|null
     *     }>
     * }
     */
    public function forFacility(
        Facility $facility,
        string $date,
        int $participants = 1,
        ?User $user = null,
        ?CarbonInterface $now = null,
    ): array {
        $facility->loadMissing(['facilityType', 'operatingHours', 'blackouts']);

        $rules = $this->ruleResolver->forFacility($facility);
        $context = AvailabilityContext::make('interval', $facility, $date, $rules, $participants, $user, $now);

        return [
            'resource_type' => 'interval',
            'resource_id' => (int) $facility->getKey(),
            'service_date' => $context->serviceDateString(),
            'timezone' => $context->timezone(),
            'requires_approval' => $rules->requiresApproval,
            'slots' => $this->intervalStrategy->availability($context),
        ];
    }

    /**
     * Ketersediaan meja kantin untuk slot tetap pada satu tanggal layanan.
     *
     * @return array{
     *     resource_type: string,
     *     resource_id: int,
     *     service_date: string,
     *     timezone: string,
     *     requires_approval: bool,
     *     no_show_grace_minutes: int,
     *     slots: array<int, array{
     *         start: string,
     *         end: string,
     *         local_start: string,
     *         local_end: string,
     *         available: bool,
     *         reason: string|null
     *     }>
     * }
     */
    public function forCanteenTable(
        CanteenTable $table,
        string $date,
        int $participants = 1,
        ?User $user = null,
        ?CarbonInterface $now = null,
    ): array {
        $table->loadMissing('canteen.timeSlots');
        $canteen = $table->canteen;

        $rules = $this->ruleResolver->forCanteenTable($table);
        $context = AvailabilityContext::make('table_slot', $table, $date, $rules, $participants, $user, $now);

        return [
            'resource_type' => 'table_slot',
            'resource_id' => (int) $table->getKey(),
            'service_date' => $context->serviceDateString(),
            'timezone' => $context->timezone(),
            'requires_approval' => false,
            'no_show_grace_minutes' => $canteen->no_show_grace_minutes ?? 0,
            'slots' => $this->tableSlotStrategy->availability($context),
        ];
    }

    /**
     * Ketersediaan seluruh slot dan meja untuk satu kantin pada satu tanggal layanan.
     *
     * Mengembalikan sisa meja per slot dan status setiap meja agar UI kantin
     * dapat memilih slot dan meja tanpa N+1 query.
     *
     * @return array{
     *     resource_type: string,
     *     resource_id: int,
     *     service_date: string,
     *     timezone: string,
     *     requires_approval: bool,
     *     no_show_grace_minutes: int,
     *     slots: array<int, array{
     *         time_slot_id: int,
     *         label: string,
     *         start: string,
     *         end: string,
     *         local_start: string,
     *         local_end: string,
     *         available: bool,
     *         remaining_tables: int,
     *         total_tables: int,
     *         reason: string|null,
     *         tables: array<int, array{
     *             id: int,
     *             code: string,
     *             seat_count: int,
     *             zone: string|null,
     *             sufficient_seats: bool,
     *             available: bool,
     *             reason: string|null
     *         }>
     *     }>
     * }
     */
    public function forCanteen(
        Canteen $canteen,
        string $date,
        int $participants = 1,
        ?User $user = null,
        ?CarbonInterface $now = null,
    ): array {
        $canteen->loadMissing([
            'tables' => fn ($query) => $query->active()->orderBy('seat_count')->orderBy('code'),
            'timeSlots' => fn ($query) => $query->active()->orderBy('sort_order')->orderBy('start_time'),
        ]);

        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $serviceDay = CarbonImmutable::createFromFormat('Y-m-d', $date, $timezone)->startOfDay();
        $serviceDate = $serviceDay->toDateString();
        $nowUtc = ($now ? CarbonImmutable::instance($now) : CarbonImmutable::now('UTC'))->utc();

        $tables = $canteen->tables;
        $tableIds = $tables->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $takenPairs = $this->slotQueries->takenPairsForCanteen($canteen, $tableIds, $serviceDate);

        $slots = [];

        foreach ($canteen->timeSlots as $slot) {
            if ($slot->start_time === null || $slot->end_time === null) {
                continue;
            }

            $startLocal = $serviceDay->setTime(
                (int) $slot->start_time->format('H'),
                (int) $slot->start_time->format('i'),
                (int) $slot->start_time->format('s'),
            );
            $endLocal = $serviceDay->setTime(
                (int) $slot->end_time->format('H'),
                (int) $slot->end_time->format('i'),
                (int) $slot->end_time->format('s'),
            );

            if ($endLocal->lessThanOrEqualTo($startLocal)) {
                $endLocal = $endLocal->addDay();
            }

            $startUtc = $startLocal->utc();
            $endUtc = $endLocal->utc();
            $isPast = $startUtc->lessThan($nowUtc);

            $slotTables = [];
            $remainingTables = 0;

            foreach ($tables as $table) {
                $sufficientSeats = $participants <= $table->seat_count;
                $isTaken = isset($takenPairs[$table->getKey().':'.$slot->getKey()]);

                $reason = null;

                if ($isPast) {
                    $reason = 'Slot waktu sudah lewat.';
                } elseif (! $sufficientSeats) {
                    $reason = sprintf('Kursi tidak cukup (%d kursi).', $table->seat_count);
                } elseif ($isTaken) {
                    $reason = 'Meja sudah dipesan pada slot ini.';
                }

                $tableAvailable = $reason === null;

                if ($tableAvailable) {
                    $remainingTables++;
                }

                $slotTables[] = [
                    'id' => (int) $table->getKey(),
                    'code' => $table->code,
                    'seat_count' => (int) $table->seat_count,
                    'zone' => $table->zone,
                    'sufficient_seats' => $sufficientSeats,
                    'available' => $tableAvailable,
                    'reason' => $reason,
                ];
            }

            $slotReason = null;

            if ($isPast) {
                $slotReason = 'Slot waktu sudah lewat.';
            } elseif ($tables->isEmpty()) {
                $slotReason = 'Belum ada meja aktif pada kantin ini.';
            } elseif ($remainingTables === 0) {
                $hasEnoughSeats = $tables->contains(fn (CanteenTable $t): bool => $t->seat_count >= $participants);
                $slotReason = $hasEnoughSeats
                    ? 'Semua meja untuk slot ini sudah penuh.'
                    : sprintf('Tidak ada meja dengan kapasitas %d kursi.', $participants);
            }

            $slots[] = [
                'time_slot_id' => (int) $slot->getKey(),
                'label' => $slot->label,
                'start' => $startUtc->toIso8601String(),
                'end' => $endUtc->toIso8601String(),
                'local_start' => $startLocal->format('H:i'),
                'local_end' => $endLocal->format('H:i'),
                'available' => $remainingTables > 0,
                'remaining_tables' => $remainingTables,
                'total_tables' => $tables->count(),
                'reason' => $slotReason,
                'tables' => $slotTables,
            ];
        }

        return [
            'resource_type' => 'canteen',
            'resource_id' => (int) $canteen->getKey(),
            'service_date' => $serviceDate,
            'timezone' => $timezone,
            'requires_approval' => false,
            'no_show_grace_minutes' => (int) ($canteen->no_show_grace_minutes ?? 0),
            'slots' => $slots,
        ];
    }
}
