<?php

namespace App\Services\Availability\Strategies;

use App\Models\Facility;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Query bentrok interval untuk reservasi ruangan.
 *
 * Tabel `reservations` baru dibuat pada F05; selama belum ada query
 * mengembalikan nol sehingga engine tetap dapat dipakai lebih dulu.
 */
class RoomAvailabilityQuery
{
    /**
     * Status yang menahan slot ruangan.
     *
     * @var array<int, string>
     */
    public const HOLDING_STATUSES = ['pending', 'approved', 'checked_in'];

    /**
     * Status yang dihitung terhadap kuota mingguan (EC-11).
     *
     * @var array<int, string>
     */
    public const QUOTA_STATUSES = ['pending', 'approved', 'checked_in', 'completed'];

    /**
     * Jumlah reservasi yang beririsan dengan interval (termasuk buffer).
     */
    public function conflictCount(
        Facility $facility,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        int $bufferMinutes = 0,
        ?int $ignoreReservationId = null,
    ): int {
        if (! Schema::hasTable('reservations')) {
            return 0;
        }

        $start = CarbonImmutable::instance($startsAt)->utc()->subMinutes($bufferMinutes);
        $end = CarbonImmutable::instance($endsAt)->utc()->addMinutes($bufferMinutes);

        $query = DB::table('reservations')
            ->whereNull('deleted_at')
            ->where('facility_id', $facility->getKey())
            ->whereIn('status', self::HOLDING_STATUSES)
            ->where('starts_at', '<', $end->toDateTimeString())
            ->where('ends_at', '>', $start->toDateTimeString());

        if ($ignoreReservationId !== null) {
            $query->where('id', '!=', $ignoreReservationId);
        }

        return (int) $query->count();
    }

    /**
     * Jumlah blackout yang beririsan dengan interval.
     *
     * Dibandingkan langsung sebagai UTC di database agar tidak terpengaruh
     * konversi timezone pada cast model.
     */
    public function blackoutCount(
        Facility $facility,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
    ): int {
        return (int) DB::table('blackout_dates')
            ->where('facility_id', $facility->getKey())
            ->where('starts_at', '<', CarbonImmutable::instance($endsAt)->utc()->toDateTimeString())
            ->where('ends_at', '>', CarbonImmutable::instance($startsAt)->utc()->toDateTimeString())
            ->count();
    }

    /**
     * Jumlah reservasi aktif user pada sebuah fasilitas dalam rentang minggu.
     */
    public function activeCountForUser(
        User $user,
        Facility $facility,
        CarbonInterface $weekStart,
        CarbonInterface $weekEnd,
        ?int $ignoreReservationId = null,
    ): int {
        if (! Schema::hasTable('reservations')) {
            return 0;
        }

        $query = DB::table('reservations')
            ->whereNull('deleted_at')
            ->where('user_id', $user->getKey())
            ->where('facility_id', $facility->getKey())
            ->whereIn('status', self::QUOTA_STATUSES)
            ->where('starts_at', '>=', $weekStart->toDateTimeString())
            ->where('starts_at', '<', $weekEnd->toDateTimeString());

        if ($ignoreReservationId !== null) {
            $query->where('id', '!=', $ignoreReservationId);
        }

        return (int) $query->count();
    }
}
