<?php

use App\Enums\ReservationStatus;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Report\ReservationCsvExport;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('non-admin users are forbidden from reports page and csv export', function () {
    $user = User::factory()->user()->create();
    $manager = User::factory()->manager()->create();

    $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.reports.export'))->assertForbidden();

    $this->actingAs($manager)->get(route('admin.reports.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('admin.reports.export'))->assertForbidden();
});

test('admin csv export includes utf-8 bom, headers, and respects filters', function () {
    $admin = User::factory()->admin()->create();
    $facilityA = Facility::factory()->create(['name' => 'Ruang Rapat 1']);
    $facilityB = Facility::factory()->create(['name' => 'Lab Fisika']);

    $targetDate = CarbonImmutable::parse('2026-11-15 09:00:00', 'Asia/Jakarta');

    $matching = Reservation::factory()->approved()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $targetDate->toDateString(),
        'starts_at' => $targetDate,
        'ends_at' => $targetDate->addHour(),
        'purpose' => 'Rapat evaluasi semester',
    ]);

    // Fasilitas berbeda (harus tersaring keluar)
    Reservation::factory()->approved()->create([
        'facility_id' => $facilityB->id,
        'service_date' => $targetDate->toDateString(),
        'starts_at' => $targetDate,
        'ends_at' => $targetDate->addHour(),
    ]);

    // Status berbeda (harus tersaring keluar)
    Reservation::factory()->cancelled()->create([
        'facility_id' => $facilityA->id,
        'service_date' => $targetDate->toDateString(),
        'starts_at' => $targetDate,
        'ends_at' => $targetDate->addHour(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.reports.export', [
        'from' => '2026-11-15',
        'to' => '2026-11-15',
        'facility_id' => $facilityA->id,
        'status' => ReservationStatus::Approved->value,
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();

    $withoutBom = substr($content, 3);
    $lines = array_values(array_filter(
        preg_split('/\r\n|\r|\n/', trim($withoutBom)) ?: [],
        static fn (string $line): bool => $line !== '',
    ));

    expect($lines)->toHaveCount(2);

    $headers = str_getcsv($lines[0], ReservationCsvExport::DELIMITER);
    expect($headers)->toBe(ReservationCsvExport::HEADERS);

    $row = str_getcsv($lines[1], ReservationCsvExport::DELIMITER);
    expect($row[0])->toBe($matching->code)
        ->and($row[2])->toBe('Ruang Rapat 1')
        ->and($row[9])->toBe('Disetujui');
});

test('csv export escapes formula injection prefixes =, +, -, and @', function () {
    $admin = User::factory()->admin()->create();
    $facility = Facility::factory()->create(['name' => 'Ruang Uji']);
    $date = CarbonImmutable::parse('2026-11-18 10:00:00', 'Asia/Jakarta');

    $maliciousUser = User::factory()->user()->create([
        'name' => '=CMD|\' /C calc\'!A0',
    ]);

    $payloads = [
        '=SUM(A1:A10)',
        '+1+1',
        '-2+3',
        '@SUM(1+1)',
    ];

    foreach ($payloads as $idx => $payload) {
        Reservation::factory()->approved()->create([
            'user_id' => $maliciousUser->id,
            'facility_id' => $facility->id,
            'service_date' => $date->toDateString(),
            'starts_at' => $date->addHours($idx),
            'ends_at' => $date->addHours($idx + 1),
            'purpose' => $payload,
        ]);
    }

    $response = $this->actingAs($admin)->get(route('admin.reports.export', [
        'from' => '2026-11-18',
        'to' => '2026-11-18',
    ]));

    $response->assertOk();

    $withoutBom = substr($response->streamedContent(), 3);
    $lines = array_values(array_filter(
        preg_split('/\r\n|\r|\n/', trim($withoutBom)) ?: [],
        static fn (string $line): bool => $line !== '',
    ));

    // 1 header + 4 rows
    expect($lines)->toHaveCount(5);

    $exportedPurposes = [];
    for ($i = 1; $i < count($lines); $i++) {
        $cols = str_getcsv($lines[$i], ReservationCsvExport::DELIMITER);
        expect($cols[4])->toBe("'=CMD|' /C calc'!A0");
        $exportedPurposes[] = $cols[10];
    }

    foreach ($payloads as $payload) {
        expect($exportedPurposes)->toContain("'".$payload);
    }
});

test('invalid date range filter is rejected with validation error', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'from' => '2026-11-20',
            'to' => '2026-11-10',
        ]))
        ->assertSessionHasErrors('to');
});
