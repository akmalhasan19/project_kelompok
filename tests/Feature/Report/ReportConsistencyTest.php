<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Report\ReservationCsvExport;
use Carbon\CarbonImmutable;
use Database\Seeders\CanteenSeeder;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([
        RolePermissionSeeder::class,
        FacilitySeeder::class,
        CanteenSeeder::class,
    ]);
});

test('report summary, paginated table, trend, and csv export match identically for same filter', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->user()->create();

    $facilities = Facility::query()->limit(2)->get();
    $canteen = Canteen::query()->firstOrFail();
    $table = CanteenTable::query()->where('canteen_id', $canteen->id)->firstOrFail();
    $slot = TimeSlot::query()->where('canteen_id', $canteen->id)->firstOrFail();

    $day1 = CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Jakarta');
    $day2 = CarbonImmutable::parse('2026-11-21 11:00:00', 'Asia/Jakarta');

    // 4 reservasi ruangan di dalam rentang
    Reservation::factory()->pending()->create([
        'user_id' => $user->id,
        'facility_id' => $facilities[0]->id,
        'service_date' => $day1->toDateString(),
        'starts_at' => $day1,
        'ends_at' => $day1->addHour(),
    ]);
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facilities[0]->id,
        'service_date' => $day1->toDateString(),
        'starts_at' => $day1->addHours(2),
        'ends_at' => $day1->addHours(3),
    ]);
    Reservation::factory()->completed()->create([
        'user_id' => $user->id,
        'facility_id' => $facilities[1]->id,
        'service_date' => $day2->toDateString(),
        'starts_at' => $day2,
        'ends_at' => $day2->addHour(),
    ]);
    Reservation::factory()->cancelled()->create([
        'user_id' => $user->id,
        'facility_id' => $facilities[1]->id,
        'service_date' => $day2->toDateString(),
        'starts_at' => $day2->addHours(2),
        'ends_at' => $day2->addHours(3),
    ]);

    // 1 reservasi kantin di dalam rentang
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => $day2->toDateString(),
        'starts_at' => $day2,
        'ends_at' => $day2->addMinutes(30),
        'participant_count' => 2,
    ]);

    // 1 draft (harus dikecualikan di semua tampilan & CSV)
    Reservation::factory()->draft()->create([
        'user_id' => $user->id,
        'facility_id' => $facilities[0]->id,
        'service_date' => $day1->toDateString(),
        'starts_at' => $day1->addHours(4),
        'ends_at' => $day1->addHours(5),
    ]);

    $params = [
        'from' => '2026-11-20',
        'to' => '2026-11-21',
    ];

    $reportResponse = $this->actingAs($admin)
        ->get(route('admin.reports.index', $params))
        ->assertOk();

    $reportResponse->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Reports')
        ->where('summary.total', 5)
        ->where('reservations.total', 5)
        ->has('reservations.data', 5)
        ->where('dailyTrend', fn ($trend) => collect($trend)->sum('total') === 5)
    );

    $csvResponse = $this->actingAs($admin)
        ->get(route('admin.reports.export', $params))
        ->assertOk();

    $withoutBom = substr($csvResponse->streamedContent(), 3);
    $lines = array_values(array_filter(
        preg_split('/\r\n|\r|\n/', trim($withoutBom)) ?: [],
        static fn (string $line): bool => $line !== '',
    ));

    // 1 header + 5 baris data = 6 baris
    expect($lines)->toHaveCount(6);
    expect(str_getcsv($lines[0], ReservationCsvExport::DELIMITER))->toBe(ReservationCsvExport::HEADERS);
});

test('reports page executes constant number of queries without n+1 regardless of row count', function () {
    $admin = User::factory()->admin()->create();
    $facility = Facility::query()->firstOrFail();
    $date = CarbonImmutable::parse('2026-11-22 08:00:00', 'Asia/Jakarta');

    // Uji dengan 2 baris
    Reservation::factory()->count(2)->approved()->create([
        'facility_id' => $facility->id,
        'service_date' => $date->toDateString(),
        'starts_at' => $date,
        'ends_at' => $date->addHour(),
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();
    $queriesWith2Rows = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Tambah 10 baris lagi (total 12 baris, masih dalam 1 halaman 15 baris)
    Reservation::factory()->count(10)->completed()->create([
        'facility_id' => $facility->id,
        'service_date' => $date->toDateString(),
        'starts_at' => $date->addHours(2),
        'ends_at' => $date->addHours(3),
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();
    $queriesWith12Rows = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWith12Rows)->toBeLessThanOrEqual($queriesWith2Rows);
});
