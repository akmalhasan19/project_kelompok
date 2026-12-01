<?php

namespace App\Services\Availability\Strategies;

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Query klaim slot meja kantin.
 *
 * Tabel `slot_claims` dan `reservations` baru dibuat pada F05; selama belum
 * ada query mengembalikan "tidak diklaim".
 */
class SlotAvailabilityQuery
{
    /**
     * Status reservasi yang menahan slot meja.
     *
     * @var array<int, string>
     */
    public const HOLDING_STATUSES = ['pending', 'approved', 'checked_in'];

    /**
     * Apakah kombinasi meja, slot, dan tanggal sudah diklaim reservasi aktif.
     */
    public function isSlotTaken(
        CanteenTable $table,
        TimeSlot $slot,
        string $serviceDate,
        ?int $ignoreReservationId = null,
    ): bool {
        if (Schema::hasTable('slot_claims')) {
            $claimQuery = DB::table('slot_claims')
                ->where('canteen_table_id', $table->getKey())
                ->where('time_slot_id', $slot->getKey())
                ->whereDate('service_date', $serviceDate)
                ->whereNull('released_at');

            if ($ignoreReservationId !== null) {
                $claimQuery->where('reservation_id', '!=', $ignoreReservationId);
            }

            if ($claimQuery->exists()) {
                return true;
            }
        }

        if (! Schema::hasTable('reservations')) {
            return false;
        }

        $reservationQuery = DB::table('reservations')
            ->whereNull('deleted_at')
            ->where('canteen_table_id', $table->getKey())
            ->where('time_slot_id', $slot->getKey())
            ->whereDate('service_date', $serviceDate)
            ->whereIn('status', self::HOLDING_STATUSES);

        if ($ignoreReservationId !== null) {
            $reservationQuery->where('id', '!=', $ignoreReservationId);
        }

        return $reservationQuery->exists();
    }

    /**
     * Ambil seluruh pasangan meja+slot yang sudah terpakai untuk satu kantin pada tanggal tertentu.
     *
     * @param  array<int, int>  $tableIds
     * @return array<string, bool>
     */
    public function takenPairsForCanteen(Canteen $canteen, array $tableIds, string $serviceDate): array
    {
        if ($tableIds === []) {
            return [];
        }

        $taken = [];

        if (Schema::hasTable('slot_claims')) {
            $claims = DB::table('slot_claims')
                ->whereIn('canteen_table_id', $tableIds)
                ->whereDate('service_date', $serviceDate)
                ->whereNull('released_at')
                ->get(['canteen_table_id', 'time_slot_id']);

            foreach ($claims as $claim) {
                $taken[$claim->canteen_table_id.':'.$claim->time_slot_id] = true;
            }
        }

        if (Schema::hasTable('reservations')) {
            $reservations = DB::table('reservations')
                ->whereNull('deleted_at')
                ->whereIn('canteen_table_id', $tableIds)
                ->whereNotNull('time_slot_id')
                ->whereDate('service_date', $serviceDate)
                ->whereIn('status', self::HOLDING_STATUSES)
                ->get(['canteen_table_id', 'time_slot_id']);

            foreach ($reservations as $reservation) {
                $taken[$reservation->canteen_table_id.':'.$reservation->time_slot_id] = true;
            }
        }

        return $taken;
    }
}
