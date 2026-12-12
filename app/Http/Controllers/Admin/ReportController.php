<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\Canteen;
use App\Models\Facility;
use App\Services\Report\ReportService;
use App\Services\Report\ReservationCsvExport;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller halaman laporan dan export CSV Admin.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ReservationCsvExport $csvExport,
    ) {}

    public function index(ReportFilterRequest $request): Response
    {
        Gate::authorize('report.viewGlobal');

        $filter = $request->toFilter();

        $facilities = Facility::query()
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name'])
            ->map(fn (Facility $facility): array => [
                'id' => $facility->getKey(),
                'label' => $facility->name.($facility->building ? " ({$facility->building->name})" : ''),
            ])
            ->values()
            ->all();

        $canteens = Canteen::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'location'])
            ->map(fn (Canteen $canteen): array => [
                'id' => $canteen->getKey(),
                'label' => "{$canteen->name} ({$canteen->code})",
            ])
            ->values()
            ->all();

        $statusOptions = array_map(
            static fn (ReservationStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            array_filter(
                ReservationStatus::cases(),
                static fn (ReservationStatus $status): bool => $status !== ReservationStatus::Draft,
            ),
        );

        return Inertia::render('Admin/Reports', [
            'filters' => $filter->toArray(),
            'periodLabel' => $filter->periodLabel(),
            'summary' => $this->reportService->getSummary($filter),
            'dailyTrend' => $this->reportService->getDailyTrend($filter),
            'facilityUtilization' => $this->reportService->getFacilityUtilization($filter, 10),
            'canteenUtilization' => $this->reportService->getCanteenUtilization($filter, 10),
            'reservations' => $this->reportService->getPaginatedReservations($filter, 15),
            'facilities' => $facilities,
            'canteens' => $canteens,
            'statusOptions' => array_values($statusOptions),
        ]);
    }

    public function export(ReportFilterRequest $request): StreamedResponse
    {
        Gate::authorize('report.viewGlobal');

        $filter = $request->toFilter();

        return $this->csvExport->download($filter);
    }
}
