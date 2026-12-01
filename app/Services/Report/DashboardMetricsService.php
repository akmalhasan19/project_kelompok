<?php

namespace App\Services\Report;

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Reservation;
use Carbon\CarbonImmutable;

/**
 * Service agregasi metrik operasional untuk Dashboard Admin dan Laporan.
 *
 * Definisi metrik:
 * - `total`: jumlah seluruh reservasi non-draft yang cocok dengan filter.
 * - `active`: jumlah reservasi penahan slot (`pending` + `approved` + `checked_in`).
 * - `approval_rate`: persentase reservasi yang disetujui (`approved`, `checked_in`,
 *   `completed`, `no_show`) dibanding total reservasi yang sudah diputuskan
 *   (`approved_pool + rejected`). Bernilai 0.0 jika belum ada keputusan.
 * - `cancellation_rate`: persentase `cancelled` terhadap `total` non-draft.
 * - `no_show_rate`: persentase `no_show` terhadap reservasi berstatus disetujui
 *   yang waktunya telah lewat atau telah diproses (`checked_in` + `completed`
 *   + `no_show` + `approved` dengan `ends_at <= now`).
 */
class DashboardMetricsService
{
    /**
     * Hitung ringkasan metrik menggunakan satu query agregasi SQL.
     *
     * @return array{
     *     total: int,
     *     active: int,
     *     pending: int,
     *     approved: int,
     *     checked_in: int,
     *     completed: int,
     *     cancelled: int,
     *     rejected: int,
     *     expired: int,
     *     no_show: int,
     *     approval_rate: float,
     *     cancellation_rate: float,
     *     no_show_rate: float
     * }
     */
    public function getSummary(?ReportFilter $filter = null): array
    {
        $activeFilter = $filter ?? new ReportFilter;
        $nowUtc = CarbonImmutable::now('UTC')->format('Y-m-d H:i:s');

        $query = $activeFilter->applyToQuery(Reservation::query());

        /** @var object|null $row */
        $row = $query
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending_count', [ReservationStatus::Pending->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as approved_count', [ReservationStatus::Approved->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as checked_in_count', [ReservationStatus::CheckedIn->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_count', [ReservationStatus::Completed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled_count', [ReservationStatus::Cancelled->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as rejected_count', [ReservationStatus::Rejected->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as expired_count', [ReservationStatus::Expired->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as no_show_count', [ReservationStatus::NoShow->value])
            ->selectRaw(
                'SUM(CASE WHEN status = ? AND ends_at <= ? THEN 1 ELSE 0 END) as approved_past_count',
                [ReservationStatus::Approved->value, $nowUtc],
            )
            ->toBase()
            ->first();

        $total = (int) ($row->total_count ?? 0);
        $pending = (int) ($row->pending_count ?? 0);
        $approved = (int) ($row->approved_count ?? 0);
        $checkedIn = (int) ($row->checked_in_count ?? 0);
        $completed = (int) ($row->completed_count ?? 0);
        $cancelled = (int) ($row->cancelled_count ?? 0);
        $rejected = (int) ($row->rejected_count ?? 0);
        $expired = (int) ($row->expired_count ?? 0);
        $noShow = (int) ($row->no_show_count ?? 0);
        $approvedPast = (int) ($row->approved_past_count ?? 0);

        $active = $pending + $approved + $checkedIn;
        $approvedPool = $approved + $checkedIn + $completed + $noShow;
        $decided = $approvedPool + $rejected;
        $noShowDenominator = $checkedIn + $completed + $noShow + $approvedPast;

        $approvalRate = $decided > 0 ? round(($approvedPool / $decided) * 100, 1) : 0.0;
        $cancellationRate = $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0;
        $noShowRate = $noShowDenominator > 0 ? round(($noShow / $noShowDenominator) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'active' => $active,
            'pending' => $pending,
            'approved' => $approved,
            'checked_in' => $checkedIn,
            'completed' => $completed,
            'cancelled' => $cancelled,
            'rejected' => $rejected,
            'expired' => $expired,
            'no_show' => $noShow,
            'approval_rate' => $approvalRate,
            'cancellation_rate' => $cancellationRate,
            'no_show_rate' => $noShowRate,
        ];
    }

    /**
     * Ambil daftar antrean reservasi pending terbaru untuk dashboard admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecentPending(int $limit = 5): array
    {
        return Reservation::query()
            ->where('status', ReservationStatus::Pending->value)
            ->with([
                'user:id,name,email',
                'facility:id,building_id,code,name',
                'facility.building:id,name',
                'canteenTable:id,canteen_id,code',
                'canteenTable.canteen:id,name',
            ])
            ->orderBy('starts_at')
            ->limit($limit)
            ->get()
            ->map(function (Reservation $reservation): array {
                $startLocal = $reservation->starts_at?->setTimezone(ReportFilter::LOCAL_TIMEZONE);
                $endLocal = $reservation->ends_at?->setTimezone(ReportFilter::LOCAL_TIMEZONE);

                $resourceName = $reservation->facility !== null
                    ? $reservation->facility->name
                    : ($reservation->canteenTable->canteen->name ?? 'Kantin').' · Meja '.($reservation->canteenTable->code ?? '-');

                return [
                    'id' => $reservation->getKey(),
                    'code' => $reservation->code,
                    'user_name' => $reservation->user->name ?? 'Pengguna',
                    'resource_name' => $resourceName,
                    'building_name' => $reservation->facility?->building?->name,
                    'service_date_label' => $startLocal?->format('d M Y') ?? '—',
                    'time_range_label' => $startLocal && $endLocal
                        ? $startLocal->format('H:i').'–'.$endLocal->format('H:i').' WIB'
                        : '—',
                    'participant_count' => $reservation->participant_count,
                    'status' => $reservation->status->value,
                    'status_label' => $reservation->status->label(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Ambil aktivitas audit terbaru untuk dashboard admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecentAuditLogs(int $limit = 8): array
    {
        return AuditLog::query()
            ->with('user:id,name,email')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->getKey(),
                'action' => $log->action,
                'actor_name' => $log->user->name ?? 'Sistem',
                'auditable_type' => class_basename($log->auditable_type),
                'auditable_id' => $log->auditable_id,
                'created_at_label' => $log->created_at?->setTimezone(ReportFilter::LOCAL_TIMEZONE)->format('d M Y H:i').' WIB',
            ])
            ->values()
            ->all();
    }
}
