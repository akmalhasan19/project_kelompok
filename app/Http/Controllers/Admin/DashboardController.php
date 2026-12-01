<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        return Inertia::render('Admin/Dashboard', [
            'days' => $days,
            'periodLabel' => $filter->periodLabel(),
            'metrics' => $this->metricsService->getSummary($filter),
            'dailyTrend' => $this->reportService->getDailyTrend($filter),
            'facilityUtilization' => $this->reportService->getFacilityUtilization($filter, 5),
            'recentPending' => $this->metricsService->getRecentPending(5),
            'recentAuditLogs' => $this->metricsService->getRecentAuditLogs(8),
        ]);
    }
}
