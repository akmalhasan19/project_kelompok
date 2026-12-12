<?php

namespace App\Http\Controllers\Manager;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\ReportFilterRequest;
use App\Models\Facility;
use App\Services\Report\ReportFilter;
use App\Services\Report\ReportService;
use App\Services\Report\ReservationCsvExport;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman laporan dan export CSV Manager dengan scope dipaksa ke fasilitas
 * ter-assign. Nilai facility_id dari input tidak pernah sampai ke query
 * tanpa pemeriksaan scope di {@see self::scopedFilter()}.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ReservationCsvExport $csvExport,
    ) {}

    public function index(ReportFilterRequest $request): Response
    {
        Gate::authorize('report.viewFacility');

        $user = $request->user();
        $filter = $this->scopedFilter($request);

        $facilities = Facility::query()
            ->manageableBy($user)
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name'])
            ->map(fn (Facility $facility): array => [
                'id' => $facility->getKey(),
                'label' => $facility->name.($facility->building ? " ({$facility->building->name})" : ''),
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
            'reservations' => $this->reportService->getPaginatedReservations($filter, 15),
            'facilities' => $facilities,
            'statusOptions' => array_values($statusOptions),
            'exportRouteName' => 'manager.reports.export',
            'indexRouteName' => 'manager.reports.index',
        ]);
    }

    public function export(ReportFilterRequest $request): StreamedResponse
    {
        Gate::authorize('report.viewFacility');

        $filter = $this->scopedFilter($request);

        return $this->csvExport->download($filter);
    }

    /**
     * Bangun filter dari input tervalidasi, lalu tulis ulang facilityId
     * dengan id efektif hasil pemeriksaan scope.
     *
     * ReportFilter bersifat readonly, jadi penulisan ulang dilakukan dengan
     * membuat instance baru bernilai sama kecuali facilityId efektif.
     */
    private function scopedFilter(ReportFilterRequest $request): ReportFilter
    {
        $user = $request->user();
        $input = $request->toFilter();

        $manageableIds = Facility::query()
            ->manageableBy($user)
            ->orderBy('name')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($input->facilityId !== null) {
            if (! in_array($input->facilityId, $manageableIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke fasilitas tersebut.');
            }

            $effectiveFacilityId = $input->facilityId;
        } elseif ($manageableIds !== []) {
            $effectiveFacilityId = $manageableIds[0];
        } else {
            // Tanpa assignan dan tanpa input: sentinel yang tidak pernah cocok,
            // meniru pola [-1] pada Manager\ReservationController.
            $effectiveFacilityId = -1;
        }

        return new ReportFilter(
            from: $input->from,
            to: $input->to,
            facilityId: $effectiveFacilityId,
            status: $input->status,
            resourceType: $input->resourceType,
            canteenId: null,
        );
    }
}
