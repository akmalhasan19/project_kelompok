<?php

namespace App\Http\Controllers\Manager;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard operasional harian Manager/Admin.
 */
class DashboardController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('Admin');

        $assignedFacilities = Facility::query()
            ->manageableBy($user)
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name', 'capacity']);

        $facilityIds = $assignedFacilities->pluck('id')->all();

        $todayLocal = CarbonImmutable::now(self::LOCAL_TIMEZONE)->toDateString();

        $scopedQuery = fn () => Reservation::query()->when(
            ! $isAdmin,
            fn ($query) => $query->whereIn('facility_id', $facilityIds === [] ? [-1] : $facilityIds),
        );

        $pendingCount = $scopedQuery()->where('status', ReservationStatus::Pending)->count();
        $approvedTodayCount = $scopedQuery()
            ->where('status', ReservationStatus::Approved)
            ->whereDate('service_date', $todayLocal)
            ->count();
        $checkedInTodayCount = $scopedQuery()
            ->where('status', ReservationStatus::CheckedIn)
            ->whereDate('service_date', $todayLocal)
            ->count();
        $noShowTodayCount = $scopedQuery()
            ->where('status', ReservationStatus::NoShow)
            ->whereDate('service_date', $todayLocal)
            ->count();

        $recentPending = $scopedQuery()
            ->where('status', ReservationStatus::Pending)
            ->with(['user:id,name,email', 'facility:id,building_id,code,name', 'facility.building:id,name'])
            ->orderBy('starts_at')
            ->limit(5)
            ->get()
            ->map(function (Reservation $reservation): array {
                $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
                $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

                return [
                    'id' => $reservation->getKey(),
                    'code' => $reservation->code,
                    'user_name' => $reservation->user->name ?? 'Pengguna',
                    'facility_name' => $reservation->facility->name ?? 'Fasilitas',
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

        return Inertia::render('Manager/Dashboard', [
            'metrics' => [
                'pending' => $pendingCount,
                'approved_today' => $approvedTodayCount,
                'checked_in_today' => $checkedInTodayCount,
                'no_show_today' => $noShowTodayCount,
                'assigned_facilities' => $assignedFacilities->count(),
            ],
            'todayLabel' => CarbonImmutable::now(self::LOCAL_TIMEZONE)->format('d M Y').' (WIB)',
            'recentPending' => $recentPending,
            'assignedFacilities' => $assignedFacilities->map(fn (Facility $facility): array => [
                'id' => $facility->getKey(),
                'code' => $facility->code,
                'name' => $facility->name,
                'building' => $facility->building?->name,
            ])->values()->all(),
        ]);
    }
}
