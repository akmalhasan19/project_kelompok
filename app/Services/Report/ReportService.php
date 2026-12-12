<?php

namespace App\Services\Report;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Service laporan teragregasi: tren harian, utilisasi fasilitas, dan rincian reservasi.
 */
class ReportService
{
    public function __construct(
        private readonly DashboardMetricsService $metricsService,
    ) {}

    /**
     * Ringkasan metrik untuk filter laporan aktif.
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
    public function getSummary(ReportFilter $filter): array
    {
        return $this->metricsService->getSummary($filter);
    }

    /**
     * Tren harian reservasi berdasarkan `service_date` (WIB).
     *
     * Menggunakan satu query GROUP BY di database. Jika rentang tanggal
     * eksplisit ≤ 62 hari, hari tanpa reservasi tetap diisi nol agar
     * grafik dan tabel memiliki sumbu waktu kontinu.
     *
     * @return array<int, array{
     *     date: string,
     *     label: string,
     *     total: int,
     *     confirmed: int,
     *     cancelled: int,
     *     no_show: int
     * }>
     */
    public function getDailyTrend(ReportFilter $filter): array
    {
        $rows = $filter->applyToQuery(Reservation::query())
            ->whereNotNull('reservations.service_date')
            ->selectRaw('DATE(reservations.service_date) as trend_date')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw(
                'SUM(CASE WHEN reservations.status IN (?, ?, ?) THEN 1 ELSE 0 END) as confirmed_count',
                [
                    ReservationStatus::Approved->value,
                    ReservationStatus::CheckedIn->value,
                    ReservationStatus::Completed->value,
                ],
            )
            ->selectRaw('SUM(CASE WHEN reservations.facility_id IS NOT NULL THEN 1 ELSE 0 END) as room_count')
            ->selectRaw('SUM(CASE WHEN reservations.canteen_table_id IS NOT NULL THEN 1 ELSE 0 END) as canteen_count')
            ->selectRaw('SUM(CASE WHEN reservations.status = ? THEN 1 ELSE 0 END) as cancelled_count', [ReservationStatus::Cancelled->value])
            ->selectRaw('SUM(CASE WHEN reservations.status = ? THEN 1 ELSE 0 END) as no_show_count', [ReservationStatus::NoShow->value])
            ->groupBy(DB::raw('DATE(reservations.service_date)'))
            ->orderBy('trend_date')
            ->toBase()
            ->get();

        $byDate = [];
        foreach ($rows as $row) {
            $dateKey = (string) $row->trend_date;
            $byDate[$dateKey] = [
                'total' => (int) $row->total_count,
                'confirmed' => (int) $row->confirmed_count,
                'room_count' => (int) $row->room_count,
                'canteen_count' => (int) $row->canteen_count,
                'cancelled' => (int) $row->cancelled_count,
                'no_show' => (int) $row->no_show_count,
            ];
        }

        if ($filter->from !== null && $filter->to !== null) {
            $start = CarbonImmutable::parse($filter->from, ReportFilter::LOCAL_TIMEZONE);
            $end = CarbonImmutable::parse($filter->to, ReportFilter::LOCAL_TIMEZONE);
            $diffDays = (int) $start->diffInDays($end, false);

            if ($diffDays >= 0 && $diffDays <= 62) {
                $series = [];
                for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
                    $key = $cursor->toDateString();
                    $entry = $byDate[$key] ?? ['total' => 0, 'confirmed' => 0, 'room_count' => 0, 'canteen_count' => 0, 'cancelled' => 0, 'no_show' => 0];
                    $series[] = [
                        'date' => $key,
                        'label' => $cursor->format('d M'),
                        'total' => $entry['total'],
                        'confirmed' => $entry['confirmed'],
                        'room_count' => $entry['room_count'],
                        'canteen_count' => $entry['canteen_count'],
                        'cancelled' => $entry['cancelled'],
                        'no_show' => $entry['no_show'],
                    ];
                }

                return $series;
            }
        }

        $series = [];
        foreach ($byDate as $dateKey => $entry) {
            $series[] = [
                'date' => $dateKey,
                'label' => CarbonImmutable::parse($dateKey, ReportFilter::LOCAL_TIMEZONE)->format('d M'),
                'total' => $entry['total'],
                'confirmed' => $entry['confirmed'],
                'room_count' => $entry['room_count'],
                'canteen_count' => $entry['canteen_count'],
                'cancelled' => $entry['cancelled'],
                'no_show' => $entry['no_show'],
            ];
        }

        return $series;
    }

    /**
     * Utilisasi fasilitas teragregasi berdasarkan filter aktif.
     *
     * @return array<int, array{
     *     facility_id: int,
     *     facility_code: string,
     *     facility_name: string,
     *     building_name: string,
     *     capacity: int,
     *     total_reservations: int,
     *     confirmed_reservations: int,
     *     total_participants: int
     * }>
     */
    public function getFacilityUtilization(ReportFilter $filter, int $limit = 10): array
    {
        $rows = $filter->applyToQuery(Reservation::query())
            ->whereNotNull('reservations.facility_id')
            ->join('facilities', 'facilities.id', '=', 'reservations.facility_id')
            ->leftJoin('buildings', 'buildings.id', '=', 'facilities.building_id')
            ->selectRaw('facilities.id as facility_id')
            ->selectRaw('facilities.code as facility_code')
            ->selectRaw('facilities.name as facility_name')
            ->selectRaw('buildings.name as building_name')
            ->selectRaw('facilities.capacity as facility_capacity')
            ->selectRaw('COUNT(reservations.id) as total_reservations')
            ->selectRaw(
                'SUM(CASE WHEN reservations.status IN (?, ?, ?) THEN 1 ELSE 0 END) as confirmed_reservations',
                [
                    ReservationStatus::Approved->value,
                    ReservationStatus::CheckedIn->value,
                    ReservationStatus::Completed->value,
                ],
            )
            ->selectRaw('SUM(reservations.participant_count) as total_participants')
            ->groupBy('facilities.id', 'facilities.code', 'facilities.name', 'buildings.name', 'facilities.capacity')
            ->orderByDesc('total_reservations')
            ->orderBy('facilities.name')
            ->limit($limit)
            ->toBase()
            ->get();

        return $rows->map(fn (object $row): array => [
            'facility_id' => (int) $row->facility_id,
            'facility_code' => (string) $row->facility_code,
            'facility_name' => (string) $row->facility_name,
            'building_name' => (string) ($row->building_name ?? '—'),
            'capacity' => (int) $row->facility_capacity,
            'total_reservations' => (int) $row->total_reservations,
            'confirmed_reservations' => (int) $row->confirmed_reservations,
            'total_participants' => (int) $row->total_participants,
        ])->all();
    }

    /**
     * Utilisasi kantin teragregasi berdasarkan filter aktif.
     *
     * @return array<int, array{
     *     canteen_id: int,
     *     canteen_code: string,
     *     canteen_name: string,
     *     location: string,
     *     total_reservations: int,
     *     confirmed_reservations: int,
     *     no_show_reservations: int,
     *     total_participants: int
     * }>
     */
    public function getCanteenUtilization(ReportFilter $filter, int $limit = 10): array
    {
        $rows = $filter->applyToQuery(Reservation::query())
            ->whereNotNull('reservations.canteen_table_id')
            ->join('canteen_tables', 'canteen_tables.id', '=', 'reservations.canteen_table_id')
            ->join('canteens', 'canteens.id', '=', 'canteen_tables.canteen_id')
            ->selectRaw('canteens.id as canteen_id')
            ->selectRaw('canteens.code as canteen_code')
            ->selectRaw('canteens.name as canteen_name')
            ->selectRaw('canteens.location as canteen_location')
            ->selectRaw('COUNT(reservations.id) as total_reservations')
            ->selectRaw(
                'SUM(CASE WHEN reservations.status IN (?, ?, ?) THEN 1 ELSE 0 END) as confirmed_reservations',
                [
                    ReservationStatus::Approved->value,
                    ReservationStatus::CheckedIn->value,
                    ReservationStatus::Completed->value,
                ],
            )
            ->selectRaw('SUM(CASE WHEN reservations.status = ? THEN 1 ELSE 0 END) as no_show_reservations', [ReservationStatus::NoShow->value])
            ->selectRaw('SUM(reservations.participant_count) as total_participants')
            ->groupBy('canteens.id', 'canteens.code', 'canteens.name', 'canteens.location')
            ->orderByDesc('total_reservations')
            ->orderBy('canteens.name')
            ->limit($limit)
            ->toBase()
            ->get();

        return $rows->map(fn (object $row): array => [
            'canteen_id' => (int) $row->canteen_id,
            'canteen_code' => (string) $row->canteen_code,
            'canteen_name' => (string) $row->canteen_name,
            'location' => (string) ($row->canteen_location ?? '—'),
            'total_reservations' => (int) $row->total_reservations,
            'confirmed_reservations' => (int) $row->confirmed_reservations,
            'no_show_reservations' => (int) $row->no_show_reservations,
            'total_participants' => (int) $row->total_participants,
        ])->all();
    }

    /**
     * Rincian reservasi terpaginasi dengan eager loading minimum (tanpa N+1).
     *
     * @return LengthAwarePaginator<int, array{
     *     id: int,
     *     code: string,
     *     resource_type: string,
     *     resource_type_label: string,
     *     resource_name: string,
     *     location: string,
     *     user_name: string,
     *     user_email: string,
     *     service_date: string,
     *     service_date_label: string,
     *     time_range_label: string,
     *     participant_count: int,
     *     status: string,
     *     status_label: string,
     *     purpose: string
     * }>
     */
    public function getPaginatedReservations(ReportFilter $filter, int $perPage = 15): LengthAwarePaginator
    {
        return $this->queryForExport($filter)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Reservation $reservation): array => $this->formatReservationRow($reservation));
    }

    /**
     * Query dasar dengan eager loading untuk tabel laporan maupun export CSV.
     *
     * @return Builder<Reservation>
     */
    public function queryForExport(ReportFilter $filter): Builder
    {
        return $filter->applyToQuery(Reservation::query())
            ->with([
                'user:id,name,email,nim_nip',
                'facility:id,building_id,code,name',
                'facility.building:id,name',
                'canteenTable:id,canteen_id,code,seat_count',
                'canteenTable.canteen:id,name',
                'timeSlot:id,label,start_time,end_time',
            ])
            ->orderByDesc('reservations.service_date')
            ->orderByDesc('reservations.starts_at')
            ->orderByDesc('reservations.id');
    }

    /**
     * Format satu baris reservasi untuk tabel laporan dan export CSV.
     *
     * @return array{
     *     id: int,
     *     code: string,
     *     resource_type: string,
     *     resource_type_label: string,
     *     resource_name: string,
     *     location: string,
     *     user_name: string,
     *     user_email: string,
     *     service_date: string,
     *     service_date_label: string,
     *     time_range_label: string,
     *     participant_count: int,
     *     status: string,
     *     status_label: string,
     *     purpose: string
     * }
     */
    public function formatReservationRow(Reservation $reservation): array
    {
        $startLocal = $reservation->starts_at?->setTimezone(ReportFilter::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(ReportFilter::LOCAL_TIMEZONE);
        $isFacility = $reservation->facility_id !== null;

        if ($isFacility) {
            $resourceName = $reservation->facility->name ?? 'Fasilitas';
            $location = $reservation->facility->building->name ?? '—';
        } else {
            $canteenName = $reservation->canteenTable->canteen->name ?? 'Kantin';
            $tableCode = $reservation->canteenTable->code ?? '-';
            $resourceName = "{$canteenName} · Meja {$tableCode}";
            $location = $canteenName;
        }

        $serviceDate = $reservation->service_date?->format('Y-m-d')
            ?? $startLocal?->format('Y-m-d')
            ?? '';

        return [
            'id' => (int) $reservation->getKey(),
            'code' => (string) $reservation->code,
            'resource_type' => $isFacility ? 'facility' : 'canteen',
            'resource_type_label' => $isFacility ? 'Ruangan' : 'Kantin',
            'resource_name' => $resourceName,
            'location' => $location,
            'user_name' => $reservation->user->name ?? 'Pengguna',
            'user_email' => $reservation->user->email ?? '',
            'service_date' => $serviceDate,
            'service_date_label' => $startLocal?->format('d M Y') ?? $serviceDate,
            'time_range_label' => $startLocal && $endLocal
                ? $startLocal->format('H:i').'–'.$endLocal->format('H:i').' WIB'
                : '—',
            'participant_count' => $reservation->participant_count,
            'status' => $reservation->status->value,
            'status_label' => $reservation->status->label(),
            'purpose' => (string) ($reservation->purpose ?? ''),
        ];
    }
}
