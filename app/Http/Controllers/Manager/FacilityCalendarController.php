<?php

namespace App\Http\Controllers\Manager;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Kalender mingguan reservasi & blackout untuk Manager/Admin.
 */
class FacilityCalendarController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request): Response
    {
        $user = $request->user();

        $assignedFacilities = Facility::query()
            ->manageableBy($user)
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name', 'capacity']);

        $requestedId = (int) $request->query('facility_id', 0);

        if ($requestedId > 0) {
            $facility = Facility::query()->with('building:id,name')->findOrFail($requestedId);
            Gate::authorize('manageCalendar', $facility);

            return $this->renderCalendar($request, $facility, $assignedFacilities);
        }

        /** @var Facility|null $firstFacility */
        $firstFacility = $assignedFacilities->first();

        return $this->renderCalendar($request, $firstFacility, $assignedFacilities);
    }

    public function show(Request $request, Facility $facility): Response
    {
        Gate::authorize('manageCalendar', $facility);

        $facility->loadMissing('building:id,name');

        $assignedFacilities = Facility::query()
            ->manageableBy($request->user())
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name', 'capacity']);

        return $this->renderCalendar($request, $facility, $assignedFacilities);
    }

    /**
     * @param  Collection<int, Facility>  $assignedFacilities
     */
    private function renderCalendar(
        Request $request,
        ?Facility $selectedFacility,
        Collection $assignedFacilities,
    ): Response {
        $weekStart = $this->resolveWeekStart($request->query('week'));
        $weekEnd = $weekStart->addDays(6)->endOfDay();

        $rangeStartUtc = $weekStart->utc()->toDateTimeString();
        $rangeEndUtc = $weekEnd->utc()->toDateTimeString();

        $days = collect(range(0, 6))
            ->map(function (int $offset) use ($weekStart): array {
                $day = $weekStart->addDays($offset);

                return [
                    'date' => $day->toDateString(),
                    'day_name' => $day->locale('id')->translatedFormat('D'),
                    'day_number' => $day->format('d'),
                    'month_label' => $day->format('M'),
                ];
            })
            ->all();

        $reservations = [];
        $blackouts = [];

        if ($selectedFacility instanceof Facility) {
            $reservations = Reservation::query()
                ->where('facility_id', $selectedFacility->getKey())
                ->whereIn('status', [
                    ReservationStatus::Pending,
                    ReservationStatus::Approved,
                    ReservationStatus::CheckedIn,
                    ReservationStatus::Completed,
                ])
                ->where('starts_at', '<=', $rangeEndUtc)
                ->where('ends_at', '>=', $rangeStartUtc)
                ->with('user:id,name,email,phone')
                ->orderBy('starts_at')
                ->get()
                ->map(function (Reservation $reservation): array {
                    $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
                    $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

                    return [
                        'id' => $reservation->getKey(),
                        'code' => $reservation->code,
                        'kind' => 'room',
                        'date' => $startLocal?->toDateString() ?? $reservation->service_date?->toDateString(),
                        'time_range' => $startLocal && $endLocal
                            ? $startLocal->format('H:i').'–'.$endLocal->format('H:i').' WIB'
                            : '—',
                        'status' => $reservation->status->value,
                        'status_label' => $reservation->status->label(),
                        'title' => $reservation->purpose ?: ($reservation->user->name ?? 'Reservasi'),
                        'user_name' => $reservation->user->name ?? 'Pengguna',
                        'participant_count' => $reservation->participant_count,
                    ];
                })
                ->values()
                ->all();

            $blackouts = BlackoutDate::query()
                ->where('facility_id', $selectedFacility->getKey())
                ->where('starts_at', '<=', $rangeEndUtc)
                ->where('ends_at', '>=', $rangeStartUtc)
                ->orderBy('starts_at')
                ->get()
                ->map(function (BlackoutDate $blackout): array {
                    $startLocal = $blackout->starts_at->setTimezone(self::LOCAL_TIMEZONE);
                    $endLocal = $blackout->ends_at->setTimezone(self::LOCAL_TIMEZONE);

                    return [
                        'id' => $blackout->getKey(),
                        'kind' => 'blackout',
                        'date' => $startLocal->toDateString(),
                        'title' => $blackout->title,
                        'reason' => $blackout->reason,
                        'time_range' => $startLocal->format('H:i').'–'.$endLocal->format('H:i').' WIB',
                    ];
                })
                ->values()
                ->all();
        }

        // Slot kantin dalam minggu ini sebagai ringkasan operasional (khusus Admin atau overlay).
        $canteenSlots = $request->user()->hasRole('Admin')
            ? Reservation::query()
                ->whereNotNull('canteen_table_id')
                ->whereIn('status', [ReservationStatus::Approved, ReservationStatus::CheckedIn])
                ->where('starts_at', '<=', $rangeEndUtc)
                ->where('ends_at', '>=', $rangeStartUtc)
                ->with(['user:id,name', 'canteenTable:id,canteen_id,code', 'canteenTable.canteen:id,name'])
                ->orderBy('starts_at')
                ->limit(50)
                ->get()
                ->map(function (Reservation $reservation): array {
                    $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
                    $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

                    return [
                        'id' => $reservation->getKey(),
                        'code' => $reservation->code,
                        'kind' => 'canteen',
                        'date' => $startLocal?->toDateString(),
                        'time_range' => $startLocal && $endLocal
                            ? $startLocal->format('H:i').'–'.$endLocal->format('H:i').' WIB'
                            : '—',
                        'status' => $reservation->status->value,
                        'status_label' => $reservation->status->label(),
                        'title' => sprintf(
                            '%s · Meja %s',
                            $reservation->canteenTable->canteen->name ?? 'Kantin',
                            $reservation->canteenTable->code ?? '-',
                        ),
                        'user_name' => $reservation->user->name ?? 'Pengguna',
                        'participant_count' => $reservation->participant_count,
                    ];
                })
                ->values()
                ->all()
            : [];

        return Inertia::render('Manager/Calendar', [
            'selectedFacility' => $selectedFacility instanceof Facility ? [
                'id' => $selectedFacility->getKey(),
                'code' => $selectedFacility->code,
                'name' => $selectedFacility->name,
                'building' => $selectedFacility->building?->name,
                'capacity' => $selectedFacility->capacity,
            ] : null,
            'assignedFacilities' => $assignedFacilities->map(fn (Facility $facility): array => [
                'id' => $facility->getKey(),
                'code' => $facility->code,
                'name' => $facility->name,
                'building' => $facility->building?->name,
            ])->values()->all(),
            'week' => [
                'start' => $weekStart->toDateString(),
                'end' => $weekEnd->toDateString(),
                'label' => $weekStart->format('d M').' – '.$weekEnd->format('d M Y'),
                'prev' => $weekStart->subWeek()->toDateString(),
                'next' => $weekStart->addWeek()->toDateString(),
            ],
            'days' => $days,
            'reservations' => $reservations,
            'blackouts' => $blackouts,
            'canteenSlots' => $canteenSlots,
        ]);
    }

    private function resolveWeekStart(mixed $rawWeek): CarbonImmutable
    {
        if (is_string($rawWeek) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawWeek)) {
            try {
                $parsed = CarbonImmutable::createFromFormat('Y-m-d', $rawWeek, self::LOCAL_TIMEZONE);

                if ($parsed instanceof CarbonImmutable) {
                    return $parsed->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
                }
            } catch (Throwable) {
                // Fallback ke minggu berjalan.
            }
        }

        return CarbonImmutable::now(self::LOCAL_TIMEZONE)->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
    }
}
