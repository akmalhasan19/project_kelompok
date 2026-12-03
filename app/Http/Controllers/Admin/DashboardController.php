<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacilityImage;
use App\Services\Report\DashboardMetricsService;
use App\Services\Report\ReportFilter;
use App\Services\Report\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard metrik operasional global untuk Admin.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardMetricsService $metricsService,
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('report.viewGlobal');

        $days = (int) $request->integer('days', 14);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 14;
        }

        $filter = ReportFilter::lastDays($days);
        $facilityUtilization = $this->reportService->getFacilityUtilization($filter, 5);
        $facilityIds = array_column($facilityUtilization, 'facility_id');

        $coverUrls = $facilityIds !== []
            ? FacilityImage::query()
                ->whereIn('facility_id', $facilityIds)
                ->where('is_cover', true)
                ->get()
                ->mapWithKeys(fn (FacilityImage $img): array => [$img->facility_id => $img->publicUrl()])
                ->all()
            : [];

        $facilityUtilization = array_map(
            fn (array $item): array => array_merge($item, [
                'cover_url' => $coverUrls[$item['facility_id']] ?? null,
            ]),
            $facilityUtilization,
        );

        return Inertia::render('Admin/Dashboard', [
            'days' => $days,
            'periodLabel' => $filter->periodLabel(),
            'exportParams' => [
                'from' => $filter->from,
                'to' => $filter->to,
            ],
            'metrics' => $this->metricsService->getSummary($filter),
            'dailyTrend' => $this->reportService->getDailyTrend($filter),
            'facilityUtilization' => $facilityUtilization,
            'recentPending' => $this->metricsService->getRecentPending(5),
            'recentAuditLogs' => $this->metricsService->getRecentAuditLogs(8),
        ]);
    }
}
