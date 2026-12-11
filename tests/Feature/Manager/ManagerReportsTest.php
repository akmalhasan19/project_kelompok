<?php

use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Report\ReportFilter;
use App\Services\Report\ReportService;
use App\Services\Report\ReservationCsvExport;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Buat fasilitas ter-assign untuk manager (pivot facility_user).
 */
function makeAssignedFacility(User $manager, string $name): Facility
{
    $facility = Facility::factory()->create(['name' => $name]);
    $facility->managers()->attach($manager);

    return $facility;
}

test('manager dengan satu fasilitas ter-assign melihat hanya data fasilitas itu', function () {
    $manager = User::factory()->manager()->create();
    $assigned = makeAssignedFacility($manager, 'Ruang Rapat Utama');
    $other = Facility::factory()->create(['name' => 'Lab Fisika']);

    $user = User::factory()->user()->create();
    $day = CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Jakarta');

    Reservation::factory()->pending()->create([
        'user_id' => $user->id,
        'facility_id' => $assigned->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $assigned->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day->addHours(2),
        'ends_at' => $day->addHours(3),
    ]);
    // Di luar scope: tidak boleh muncul di mana pun.
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $other->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);

    $response = $this->actingAs($manager)->get(route('manager.reports.index'));
    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Reports')
        ->where('filters.facility_id', $assigned->id)
        ->where('summary.total', 2)
        ->where('reservations.total', 2)
        ->has('dailyTrend')
        ->where('facilityUtilization.0.facility_id', $assigned->id)
        ->where('exportRouteName', 'manager.reports.export')
    );

    $props = $response->viewData('page')['props'];
    expect(collect($props['dailyTrend'])->sum('total'))->toBe(2)
        ->and(collect($props['facilities'])->pluck('id')->all())->toBe([$assigned->id]);

    // CSV juga hanya berisi fasilitas ter-assign.
    $csv = $this->actingAs($manager)->get(route('manager.reports.export'));
    $csv->assertOk();
    $withoutBom = substr($csv->streamedContent(), 3);
    $lines = array_values(array_filter(
        preg_split('/\r\n|\r|\n/', trim($withoutBom)) ?: [],
        static fn (string $line): bool => $line !== '',
    ));
    expect($lines)->toHaveCount(3); // header + 2 baris
    expect(str_getcsv($lines[0], ReservationCsvExport::DELIMITER))->toBe(ReservationCsvExport::HEADERS);
    foreach (array_slice($lines, 1) as $line) {
        expect(str_getcsv($line, ReservationCsvExport::DELIMITER)[2])->toBe('Ruang Rapat Utama');
    }
});

test('manager tanpa assignan melihat halaman kosong', function () {
    $manager = User::factory()->manager()->create();
    $facility = Facility::factory()->create(['name' => 'Ruang Bebas']);
    Reservation::factory()->approved()->create(['facility_id' => $facility->id]);

    $this->actingAs($manager)
        ->get(route('manager.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reports')
            ->where('summary.total', 0)
            ->where('reservations.total', 0)
            ->where('facilities', [])
            ->where('facilityUtilization', [])
        );

    // CSV tanpa assignan: hanya header.
    $csv = $this->actingAs($manager)->get(route('manager.reports.export'));
    $csv->assertOk();
    $lines = array_values(array_filter(
        preg_split('/\r\n|\r|\n/', trim(substr($csv->streamedContent(), 3))) ?: [],
        static fn (string $line): bool => $line !== '',
    ));
    expect($lines)->toHaveCount(1);
});

test('facility_id di luar scope ditolak 403 pada index dan export', function () {
    $manager = User::factory()->manager()->create();
    makeAssignedFacility($manager, 'Ruang A');
    $outside = Facility::factory()->create(['name' => 'Ruang Z']);

    $this->actingAs($manager)
        ->get(route('manager.reports.index', ['facility_id' => $outside->id]))
        ->assertForbidden();

    $this->actingAs($manager)
        ->get(route('manager.reports.export', ['facility_id' => $outside->id]))
        ->assertForbidden();
});

test('admin melihat seluruh fasilitas lewat rute manager', function () {
    $admin = User::factory()->admin()->create();
    $facilityA = Facility::factory()->create(['name' => 'Ruang A-match']);
    $facilityB = Facility::factory()->create(['name' => 'Ruang B-match']);
    $user = User::factory()->user()->create();
    $day = CarbonImmutable::parse('2026-11-21 09:00:00', 'Asia/Jakarta');

    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facilityA->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);
    Reservation::factory()->pending()->create([
        'user_id' => $user->id,
        'facility_id' => $facilityB->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);

    // Tanpa facility_id: admin default ke assignan pertama (manageableBy tanpa batas),
    // tapi facility_id eksplisit di luar "assignan" admin tidak pernah 403.
    $this->actingAs($admin)
        ->get(route('manager.reports.index', ['facility_id' => $facilityB->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reports')
            ->where('summary.total', 1)
        );

    // Paritas: nilai yang ditampilkan identik dengan service admin untuk filter yang sama.
    $filter = new ReportFilter(facilityId: $facilityB->id);
    $expected = app(ReportService::class)->getSummary($filter);

    $response = $this->actingAs($admin)
        ->get(route('manager.reports.index', ['facility_id' => $facilityB->id]));
    expect($response->viewData('page')['props']['summary'])->toBe($expected);
});

test('user biasa dan canteen staff ditolak pada index dan export manager', function () {
    $user = User::factory()->user()->create();
    $staff = User::factory()->canteenStaff()->create();

    foreach ([$user, $staff] as $actor) {
        $this->actingAs($actor)->get(route('manager.reports.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('manager.reports.export'))->assertForbidden();
    }
});

test('summary manager identik dengan summary admin untuk filter fasilitas yang sama', function () {
    $manager = User::factory()->manager()->create();
    $assigned = makeAssignedFacility($manager, 'Ruang Konsistensi');
    $user = User::factory()->user()->create();
    $day = CarbonImmutable::parse('2026-11-22 09:00:00', 'Asia/Jakarta');

    Reservation::factory()->count(2)->pending()->create([
        'user_id' => $user->id,
        'facility_id' => $assigned->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $assigned->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day->addHours(2),
        'ends_at' => $day->addHours(3),
    ]);

    $expected = app(ReportService::class)
        ->getSummary(new ReportFilter(facilityId: $assigned->id));

    $response = $this->actingAs($manager)
        ->get(route('manager.reports.index', ['facility_id' => $assigned->id]));
    $response->assertOk();

    expect($response->viewData('page')['props']['summary'])->toBe($expected)
        ->and($response->viewData('page')['props']['summary']['total'])->toBe(3);
});
