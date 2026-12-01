<?php

use App\Enums\ReservationStatus;
use App\Models\Facility;
use App\Models\Reservation;
use App\Services\Report\DashboardMetricsService;
use App\Services\Report\ReportFilter;
use App\Services\Report\ReportService;
use Carbon\CarbonImmutable;

test('dashboard metrics excludes draft and calculates rates accurately', function () {
    $facilityA = Facility::factory()->create(['name' => 'Ruang Seminar A']);
    $facilityB = Facility::factory()->create(['name' => 'Lab Komputer B']);

    $baseDate = CarbonImmutable::now('Asia/Jakarta')->subDays(2)->setTime(10, 0);
    $pastDate = CarbonImmutable::now('Asia/Jakarta')->subDays(5)->setTime(9, 0);
    $futureDate = CarbonImmutable::now('Asia/Jakarta')->addDays(2)->setTime(14, 0);

    // 1 draft (harus dikecualikan dari metrik total)
    Reservation::factory()->draft()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $baseDate->toDateString(),
        'starts_at' => $baseDate,
        'ends_at' => $baseDate->addHour(),
    ]);

    // 1 pending
    Reservation::factory()->pending()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $baseDate->toDateString(),
        'starts_at' => $baseDate,
        'ends_at' => $baseDate->addHour(),
    ]);

    // 1 approved (masa depan -> tidak masuk denominator no-show)
    Reservation::factory()->approved()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $futureDate->toDateString(),
        'starts_at' => $futureDate,
        'ends_at' => $futureDate->addHour(),
    ]);

    // 1 checked_in
    Reservation::factory()->checkedIn()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $baseDate->toDateString(),
        'starts_at' => $baseDate,
        'ends_at' => $baseDate->addHour(),
    ]);

    // 2 completed
    Reservation::factory()->count(2)->completed()->create([
        'facility_id' => $facilityB->id,
        'service_date' => $pastDate->toDateString(),
        'starts_at' => $pastDate,
        'ends_at' => $pastDate->addHour(),
    ]);

    // 1 cancelled
    Reservation::factory()->cancelled()->create([
        'facility_id' => $facilityB->id,
        'service_date' => $pastDate->toDateString(),
        'starts_at' => $pastDate,
        'ends_at' => $pastDate->addHour(),
    ]);

    // 1 rejected
    Reservation::factory()->rejected()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $baseDate->toDateString(),
        'starts_at' => $baseDate,
        'ends_at' => $baseDate->addHour(),
    ]);

    // 1 no_show
    Reservation::factory()->noShow()->create([
        'facility_id' => $facilityB->id,
        'service_date' => $pastDate->toDateString(),
        'starts_at' => $pastDate,
        'ends_at' => $pastDate->addHour(),
    ]);

    // Total non-draft = 1 pending + 1 approved + 1 checked_in + 2 completed + 1 cancelled + 1 rejected + 1 no_show = 8
    // Active = 1 pending + 1 approved + 1 checked_in = 3
    // Approved pool = 1 approved + 1 checked_in + 2 completed + 1 no_show = 5
    // Decided = 5 approved_pool + 1 rejected = 6 -> approval_rate = round(5/6 * 100, 1) = 83.3
    // Cancellation rate = round(1/8 * 100, 1) = 12.5
    // No-show denominator = 1 checked_in + 2 completed + 1 no_show + 0 approved_past = 4 -> no_show_rate = round(1/4 * 100, 1) = 25.0
    $service = app(DashboardMetricsService::class);
    $summary = $service->getSummary();

    expect($summary['total'])->toBe(8)
        ->and($summary['active'])->toBe(3)
        ->and($summary['pending'])->toBe(1)
        ->and($summary['approved'])->toBe(1)
        ->and($summary['checked_in'])->toBe(1)
        ->and($summary['completed'])->toBe(2)
        ->and($summary['cancelled'])->toBe(1)
        ->and($summary['rejected'])->toBe(1)
        ->and($summary['no_show'])->toBe(1)
        ->and($summary['approval_rate'])->toBe(83.3)
        ->and($summary['cancellation_rate'])->toBe(12.5)
        ->and($summary['no_show_rate'])->toBe(25.0);
});

test('report service applies date, facility, and status filters consistently', function () {
    $facilityA = Facility::factory()->create(['name' => 'Ruang Alpha', 'capacity' => 30]);
    $facilityB = Facility::factory()->create(['name' => 'Ruang Beta', 'capacity' => 20]);

    $inRange = CarbonImmutable::parse('2026-11-10 10:00:00', 'Asia/Jakarta');
    $outRange = CarbonImmutable::parse('2026-10-01 10:00:00', 'Asia/Jakarta');

    Reservation::factory()->count(2)->completed()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $inRange->toDateString(),
        'starts_at' => $inRange,
        'ends_at' => $inRange->addHour(),
        'participant_count' => 10,
    ]);

    Reservation::factory()->cancelled()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $inRange->addDay()->toDateString(),
        'starts_at' => $inRange->addDay(),
        'ends_at' => $inRange->addDay()->addHour(),
        'participant_count' => 5,
    ]);

    // Diluar rentang tanggal
    Reservation::factory()->completed()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $outRange->toDateString(),
        'starts_at' => $outRange,
        'ends_at' => $outRange->addHour(),
    ]);

    // Fasilitas lain di dalam rentang
    Reservation::factory()->completed()->create([
        'facility_id' => $facilityB->id,
        'service_date' => $inRange->toDateString(),
        'starts_at' => $inRange,
        'ends_at' => $inRange->addHour(),
    ]);

    $reportService = app(ReportService::class);

    $filter = new ReportFilter(
        from: '2026-11-09',
        to: '2026-11-12',
        facilityId: $facilityA->id,
    );

    $summary = $reportService->getSummary($filter);
    $trend = $reportService->getDailyTrend($filter);
    $utilization = $reportService->getFacilityUtilization($filter);
    $paginated = $reportService->getPaginatedReservations($filter);

    expect($summary['total'])->toBe(3)
        ->and($summary['completed'])->toBe(2)
        ->and($summary['cancelled'])->toBe(1)
        ->and($trend)->toHaveCount(4)
        ->and(collect($trend)->sum('total'))->toBe(3)
        ->and($utilization)->toHaveCount(1)
        ->and($utilization[0]['facility_id'])->toBe($facilityA->id)
        ->and($utilization[0]['total_reservations'])->toBe(3)
        ->and($utilization[0]['confirmed_reservations'])->toBe(2)
        ->and($utilization[0]['total_participants'])->toBe(25)
        ->and($paginated->total())->toBe(3);

    // Filter tambahan berdasarkan status
    $completedOnly = new ReportFilter(
        from: '2026-11-09',
        to: '2026-11-12',
        facilityId: $facilityA->id,
        status: ReservationStatus::Completed->value,
    );

    expect($reportService->getSummary($completedOnly)['total'])->toBe(2)
        ->and($reportService->getPaginatedReservations($completedOnly)->total())->toBe(2);
});

test('dashboard metrics handles empty dataset without division by zero', function () {
    $summary = app(DashboardMetricsService::class)->getSummary();

    expect($summary['total'])->toBe(0)
        ->and($summary['approval_rate'])->toBe(0.0)
        ->and($summary['cancellation_rate'])->toBe(0.0)
        ->and($summary['no_show_rate'])->toBe(0.0);
});
