<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\TimeSlot;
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
 * Buat kantin uji lengkap dengan satu meja dan satu slot waktu.
 */
function makeAdminCanteenReportCanteen(string $name, string $code): Canteen
{
    $canteen = Canteen::factory()->create([
        'name' => $name,
        'code' => $code,
        'location' => 'Gedung Uji',
    ]);
    CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    return $canteen;
}

test('filter canteen_id pada laporan admin menyaring summary, tren, utilisasi, dan rincian ke kantin terkait', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->user()->create();
    $canteenA = makeAdminCanteenReportCanteen('Kantin Alpha', 'KNT-A01');
    $canteenB = makeAdminCanteenReportCanteen('Kantin Beta', 'KNT-B01');
    $facility = Facility::factory()->create(['name' => 'Ruang Rapat Utama']);

    $tableA = $canteenA->tables()->firstOrFail();
    $slotA = $canteenA->timeSlots()->firstOrFail();
    $tableB = $canteenB->tables()->firstOrFail();
    $slotB = $canteenB->timeSlots()->firstOrFail();

    $day = CarbonImmutable::parse('2026-11-25 09:00:00', 'Asia/Jakarta');

    $reservationA1 = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableA->id,
        'time_slot_id' => $slotA->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
        'participant_count' => 3,
    ]);
    $reservationA2 = Reservation::factory()->completed()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableA->id,
        'time_slot_id' => $slotA->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day->addHours(2),
        'ends_at' => $day->addHours(3),
        'participant_count' => 2,
    ]);

    // Kantin lain dan ruangan harus tersaring keluar.
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableB->id,
        'time_slot_id' => $slotB->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
        'participant_count' => 4,
    ]);
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.index', ['canteen_id' => $canteenA->id]));
    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Reports')
        ->where('filters.canteen_id', $canteenA->id)
        ->where('summary.total', 2)
        ->where('reservations.total', 2)
        ->has('canteenUtilization', 1)
        ->where('canteenUtilization.0.canteen_id', $canteenA->id)
        ->where('canteenUtilization.0.canteen_code', 'KNT-A01')
        ->where('canteenUtilization.0.canteen_name', 'Kantin Alpha')
        ->where('canteenUtilization.0.location', 'Gedung Uji')
        ->where('canteenUtilization.0.total_reservations', 2)
        ->where('canteenUtilization.0.confirmed_reservations', 2)
        ->where('canteenUtilization.0.no_show_reservations', 0)
        ->where('canteenUtilization.0.total_participants', 5)
    );

    $props = $response->viewData('page')['props'];
    $codes = collect($props['reservations']['data'])->pluck('code')->all();
    sort($codes);

    $expectedCodes = [$reservationA1->code, $reservationA2->code];
    sort($expectedCodes);

    expect(collect($props['dailyTrend'])->sum('total'))->toBe(2)
        ->and($codes)->toBe($expectedCodes)
        ->and(collect($props['canteens'])->pluck('label')->all())
        ->toContain('Kantin Alpha (KNT-A01)', 'Kantin Beta (KNT-B01)');
});

test('export csv admin dengan canteen_id hanya berisi reservasi kantin terkait', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->user()->create();
    $canteenA = makeAdminCanteenReportCanteen('Kantin Alpha', 'KNT-A01');
    $canteenB = makeAdminCanteenReportCanteen('Kantin Beta', 'KNT-B01');
    $facility = Facility::factory()->create(['name' => 'Ruang Rapat Utama']);

    $tableA = $canteenA->tables()->firstOrFail();
    $slotA = $canteenA->timeSlots()->firstOrFail();
    $tableB = $canteenB->tables()->firstOrFail();
    $slotB = $canteenB->timeSlots()->firstOrFail();

    $day = CarbonImmutable::parse('2026-11-26 09:00:00', 'Asia/Jakarta');

    $reservationA1 = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableA->id,
        'time_slot_id' => $slotA->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);
    $reservationA2 = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableA->id,
        'time_slot_id' => $slotA->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day->addHours(2),
        'ends_at' => $day->addHours(3),
    ]);

    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableB->id,
        'time_slot_id' => $slotB->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);
    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.reports.export', [
        'canteen_id' => $canteenA->id,
    ]));
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $withoutBom = substr($response->streamedContent(), 3);
    $lines = array_values(array_filter(
        preg_split('/\r\n|\r|\n/', trim($withoutBom)) ?: [],
        static fn (string $line): bool => $line !== '',
    ));

    expect($lines)->toHaveCount(3); // header + 2 reservasi kantin A
    expect(str_getcsv($lines[0], ReservationCsvExport::DELIMITER))->toBe(ReservationCsvExport::HEADERS);

    $codes = [];
    foreach (array_slice($lines, 1) as $line) {
        $row = str_getcsv($line, ReservationCsvExport::DELIMITER);
        $codes[] = $row[0];
        expect($row[2])->toContain('Kantin Alpha');
    }
    sort($codes);

    $expectedCodes = [$reservationA1->code, $reservationA2->code];
    sort($expectedCodes);

    expect($codes)->toBe($expectedCodes);
});

test('getCanteenUtilization menghitung total, terkonfirmasi, no-show, dan peserta secara akurat tanpa draft', function () {
    $user = User::factory()->user()->create();
    $canteenA = makeAdminCanteenReportCanteen('Kantin Alpha', 'KNT-A01');
    $canteenB = makeAdminCanteenReportCanteen('Kantin Beta', 'KNT-B01');

    $tableA = $canteenA->tables()->firstOrFail();
    $slotA = $canteenA->timeSlots()->firstOrFail();
    $tableB = $canteenB->tables()->firstOrFail();
    $slotB = $canteenB->timeSlots()->firstOrFail();

    $day = CarbonImmutable::parse('2026-11-27 09:00:00', 'Asia/Jakarta');

    $createForA = [
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableA->id,
        'time_slot_id' => $slotA->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ];

    Reservation::factory()->approved()->create([...$createForA, 'participant_count' => 4]);
    Reservation::factory()->completed()->create([
        ...$createForA,
        'starts_at' => $day->addHours(2),
        'ends_at' => $day->addHours(3),
        'participant_count' => 5,
    ]);
    Reservation::factory()->noShow()->create([
        ...$createForA,
        'starts_at' => $day->addHours(4),
        'ends_at' => $day->addHours(5),
        'participant_count' => 1,
    ]);
    Reservation::factory()->cancelled()->create([
        ...$createForA,
        'starts_at' => $day->addHours(6),
        'ends_at' => $day->addHours(7),
        'participant_count' => 2,
    ]);
    // Draft harus dikecualikan dari agregasi.
    Reservation::factory()->draft()->create([
        ...$createForA,
        'starts_at' => $day->addHours(8),
        'ends_at' => $day->addHours(9),
        'participant_count' => 99,
    ]);

    Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableB->id,
        'time_slot_id' => $slotB->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
        'participant_count' => 7,
    ]);

    $service = app(ReportService::class);

    $filtered = $service->getCanteenUtilization(new ReportFilter(canteenId: $canteenA->id));

    expect($filtered)->toHaveCount(1)
        ->and($filtered[0])->toBe([
            'canteen_id' => $canteenA->id,
            'canteen_code' => 'KNT-A01',
            'canteen_name' => 'Kantin Alpha',
            'location' => 'Gedung Uji',
            'total_reservations' => 4,
            'confirmed_reservations' => 2,
            'no_show_reservations' => 1,
            'total_participants' => 12,
        ]);

    $unfiltered = $service->getCanteenUtilization(new ReportFilter);

    expect($unfiltered)->toHaveCount(2)
        ->and($unfiltered[0]['canteen_id'])->toBe($canteenA->id)
        ->and($unfiltered[1]['canteen_id'])->toBe($canteenB->id);
});

test('canteen_id yang tidak valid ditolak dengan error validasi pada index dan export', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['canteen_id' => 999999]))
        ->assertSessionHasErrors('canteen_id');

    $this->actingAs($admin)
        ->get(route('admin.reports.export', ['canteen_id' => 999999]))
        ->assertSessionHasErrors('canteen_id');
});

test('manager yang mengirim canteen_id tidak menerima data kantin apa pun pada index dan export', function () {
    $manager = User::factory()->manager()->create();
    $facility = Facility::factory()->create(['name' => 'Ruang Rapat Utama']);
    $facility->managers()->attach($manager);

    $user = User::factory()->user()->create();
    $canteenA = makeAdminCanteenReportCanteen('Kantin Alpha', 'KNT-A01');
    $tableA = $canteenA->tables()->firstOrFail();
    $slotA = $canteenA->timeSlots()->firstOrFail();

    $day = CarbonImmutable::parse('2026-11-28 09:00:00', 'Asia/Jakarta');

    $facilityReservation1 = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);
    $facilityReservation2 = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day->addHours(2),
        'ends_at' => $day->addHours(3),
    ]);

    $canteenReservation = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => null,
        'canteen_table_id' => $tableA->id,
        'time_slot_id' => $slotA->id,
        'service_date' => $day->toDateString(),
        'starts_at' => $day,
        'ends_at' => $day->addHour(),
    ]);

    $response = $this->actingAs($manager)
        ->get(route('manager.reports.index', ['canteen_id' => $canteenA->id]));
    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Reports')
        ->where('summary.total', 2)
        ->where('reservations.total', 2)
        ->where('exportRouteName', 'manager.reports.export')
    );

    $props = $response->viewData('page')['props'];
    $codes = collect($props['reservations']['data'])->pluck('code')->all();
    sort($codes);

    $expectedCodes = [$facilityReservation1->code, $facilityReservation2->code];
    sort($expectedCodes);

    expect($props['filters']['canteen_id'])->toBeNull()
        ->and($codes)->toBe($expectedCodes)
        ->and($codes)->not->toContain($canteenReservation->code)
        ->and(array_key_exists('canteenUtilization', $props))->toBeFalse()
        ->and(array_key_exists('canteens', $props))->toBeFalse();

    $csv = $this->actingAs($manager)->get(route('manager.reports.export', [
        'canteen_id' => $canteenA->id,
    ]));
    $csv->assertOk();

    $withoutBom = substr($csv->streamedContent(), 3);
    $lines = array_values(array_filter(
        preg_split('/\r\n|\r|\n/', trim($withoutBom)) ?: [],
        static fn (string $line): bool => $line !== '',
    ));

    expect($lines)->toHaveCount(3); // header + 2 reservasi fasilitas ter-assign

    $csvCodes = [];
    foreach (array_slice($lines, 1) as $line) {
        $row = str_getcsv($line, ReservationCsvExport::DELIMITER);
        $csvCodes[] = $row[0];
        expect($row[2])->toBe('Ruang Rapat Utama');
    }
    sort($csvCodes);

    expect($csvCodes)->toBe($expectedCodes)
        ->and($csvCodes)->not->toContain($canteenReservation->code);
});
