<?php

namespace App\Services\Booking;

use App\Actions\Booking\CheckInReservationAction;
use App\Actions\Booking\CompleteReservationAction;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Sumber tunggal ringkasan booking milik satu pengguna.
 *
 * Dipakai bersama oleh `BookingController@index` dan `DashboardController`
 * agar aturan kuota mingguan dan prioritas jadwal terdekat tidak berbeda.
 */
class UserBookingSummaryService
{
    public const WEEKLY_QUOTA_LIMIT = 3;

    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly CheckInReservationAction $checkInAction,
        private readonly CompleteReservationAction $completeAction,
    ) {}

    /**
     * Jumlah reservasi pemilik dikelompokkan per status.
     *
     * @return array<string, int>
     */
    public function statusCounts(User $user): array
    {
        return Reservation::query()
            ->where('user_id', $user->getKey())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    /**
     * Ringkasan kuota mingguan dan jadwal aktif terdekat.
     *
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        $nowLocal = CarbonImmutable::now(self::LOCAL_TIMEZONE);
        $rawCounts = $this->statusCounts($user);

        $weeklyActiveCount = Reservation::query()
            ->where('user_id', $user->getKey())
            ->whereIn('status', [
                ReservationStatus::Pending->value,
                ReservationStatus::Approved->value,
                ReservationStatus::CheckedIn->value,
            ])
            ->whereBetween('starts_at', [
                $nowLocal->startOfWeek()->utc(),
                $nowLocal->endOfWeek()->utc(),
            ])
            ->count();

        $nearestModel = Reservation::query()
            ->where('user_id', $user->getKey())
            ->whereIn('status', [
                ReservationStatus::Approved->value,
                ReservationStatus::CheckedIn->value,
                ReservationStatus::Pending->value,
            ])
            ->where('ends_at', '>=', CarbonImmutable::now('UTC'))
            ->with([
                'facility:id,building_id,code,name,capacity',
                'facility.building:id,name',
                'canteenTable:id,canteen_id,code',
                'canteenTable.canteen:id,name',
                'timeSlot:id,label',
            ])
            ->orderByRaw("CASE status WHEN 'approved' THEN 0 WHEN 'checked_in' THEN 1 ELSE 2 END")
            ->orderBy('starts_at')
            ->first();

        return [
            'weekly_active_count' => $weeklyActiveCount,
            'weekly_quota_limit' => self::WEEKLY_QUOTA_LIMIT,
            'pending_count' => $rawCounts[ReservationStatus::Pending->value] ?? 0,
            'approved_count' => $rawCounts[ReservationStatus::Approved->value] ?? 0,
            'checked_in_count' => $rawCounts[ReservationStatus::CheckedIn->value] ?? 0,
            'nearest_reservation' => $nearestModel instanceof Reservation
                ? $this->nearestPayload($nearestModel, $user, $nowLocal)
                : null,
        ];
    }

    /**
     * Payload satu jadwal aktif terdekat beserta flag aksi.
     *
     * @return array<string, mixed>
     */
    private function nearestPayload(Reservation $reservation, User $user, CarbonImmutable $nowLocal): array
    {
        $isRoom = $reservation->facility_id !== null;
        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);
        $checkIn = $this->checkInAction->canCheckIn($reservation);
        $complete = $this->completeAction->canComplete($reservation);

        return [
            'id' => $reservation->getKey(),
            'code' => $reservation->code,
            'resource_type' => $isRoom ? 'interval' : 'table_slot',
            'resource_name' => $isRoom
                ? ($reservation->facility->name ?? 'Fasilitas')
                : sprintf(
                    '%s · Meja %s',
                    $reservation->canteenTable->canteen->name ?? 'Kantin',
                    $reservation->canteenTable->code ?? '-',
                ),
            'service_date_label' => $startLocal?->format('d M Y')
                ?? $reservation->service_date?->format('d M Y'),
            'time_range_label' => $startLocal && $endLocal
                ? $startLocal->format('H:i').' – '.$endLocal->format('H:i').' WIB'
                : ($reservation->timeSlot->label ?? '—'),
            'start_time_label' => $startLocal?->format('H:i').' WIB',
            'is_today' => $startLocal?->isSameDay($nowLocal) ?? false,
            'status' => $reservation->status->value,
            'status_label' => $reservation->status->label(),
            'can_check_in' => $user->can('checkIn', $reservation) && $checkIn['allowed'],
            'can_complete' => $user->can('complete', $reservation) && $complete['allowed'],
            'has_qr_pass' => $this->hasQrPass($reservation),
        ];
    }

    /**
     * Apakah reservasi kantin masih berhak menampilkan QR Pass.
     */
    private function hasQrPass(Reservation $reservation): bool
    {
        return $reservation->canteen_table_id !== null
            && in_array($reservation->status, [ReservationStatus::Approved, ReservationStatus::CheckedIn], true)
            && $reservation->ends_at !== null
            && $reservation->ends_at->greaterThanOrEqualTo(CarbonImmutable::now('UTC'));
    }
}
