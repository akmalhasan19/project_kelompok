<?php

use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Availability\AvailabilityService;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Fasilitas ruang kelas 40 orang dengan jam operasional setiap hari 07:00-21:00.
 */
function facilitySearchCandidate(array $overrides = []): Facility
{
    $facility = Facility::factory()->classroom()->create([
        'capacity' => 40,
        ...$overrides,
    ]);

    foreach (range(0, 6) as $day) {
        $facility->operatingHours()->create([
            'day_of_week' => $day,
            'opens_at' => '07:00',
            'closes_at' => '21:00',
        ]);
    }

    return $facility->refresh();
}

/**
 * Tanggal uji yang lolos batas min-notice dan max-advance default.
 */
function facilitySearchDate(): string
{
    return CarbonImmutable::now('Asia/Jakarta')->addDays(3)->toDateString();
}

/**
 * Query string katalog untuk window 09:00-11:00.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function facilitySearchQuery(string $date, array $overrides = []): array
{
    return array_merge([
        'date' => $date,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
        'participants' => 10,
    ], $overrides);
}

test('search returns only facilities that are available for the window', function () {
    $date = facilitySearchDate();

    $free = facilitySearchCandidate(['name' => 'Ruang Bebas']);
    $booked = facilitySearchCandidate(['name' => 'Ruang Terpakai']);

    Reservation::factory()->approved()->create([
        'facility_id' => $booked->id,
        'service_date' => $date,
        'starts_at' => CarbonImmutable::parse($date.' 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($date.' 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $result = app(AvailabilityService::class)->searchAvailableFacilities(
        [$free, $booked],
        $date,
        '09:00',
        '11:00',
        10,
    );

    expect($result['available_ids'])->toBe([$free->id])
        ->and($result['available_count'])->toBe(1)
        ->and($result['total_candidates'])->toBe(2);
});

test('search enforces the facility max duration override', function () {
    $date = facilitySearchDate();

    $facility = facilitySearchCandidate(['max_duration_minutes' => 120]);

    $result = app(AvailabilityService::class)->searchAvailableFacilities(
        [$facility],
        $date,
        '09:00',
        '13:00',
        10,
    );

    expect($result['available_ids'])->toBe([])
        ->and($result['available_count'])->toBe(0)
        ->and($result['total_candidates'])->toBe(1);
});

test('catalog search hides a facility with an overlapping holding reservation', function () {
    $date = facilitySearchDate();

    $free = facilitySearchCandidate(['name' => 'Ruang Bebas']);
    $booked = facilitySearchCandidate(['name' => 'Ruang Terpakai']);

    Reservation::factory()->approved()->create([
        'facility_id' => $booked->id,
        'service_date' => $date,
        'starts_at' => CarbonImmutable::parse($date.' 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($date.' 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->get('/facilities?'.http_build_query(facilitySearchQuery($date)))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Index')
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $free->id)
            ->where('availability.date', $date)
            ->where('availability.starts_at', '09:00')
            ->where('availability.ends_at', '11:00')
            ->where('availability.participants', 10)
            ->where('availability.available_count', 1)
            ->where('availability.total_candidates', 2)
        );
});

test('catalog search hides a facility that is closed on the service date', function () {
    $date = facilitySearchDate();

    $open = facilitySearchCandidate(['name' => 'Ruang Buka']);
    $closed = facilitySearchCandidate(['name' => 'Ruang Tutup']);

    $closed->operatingHours()
        ->where('day_of_week', CarbonImmutable::parse($date, 'Asia/Jakarta')->dayOfWeek)
        ->update(['is_closed' => true]);

    $this->get('/facilities?'.http_build_query(facilitySearchQuery($date)))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $open->id)
            ->where('availability.available_count', 1)
            ->where('availability.total_candidates', 2)
        );
});

test('catalog search hides a facility during a blackout', function () {
    $date = facilitySearchDate();

    $open = facilitySearchCandidate(['name' => 'Ruang Buka']);
    $blocked = facilitySearchCandidate(['name' => 'Ruang Blackout']);

    BlackoutDate::factory()->create([
        'facility_id' => $blocked->id,
        'starts_at' => CarbonImmutable::parse($date.' 08:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($date.' 12:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->get('/facilities?'.http_build_query(facilitySearchQuery($date)))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $open->id)
            ->where('availability.available_count', 1)
            ->where('availability.total_candidates', 2)
        );
});

test('catalog search prefilters capacities that cannot fit the participants exactly', function () {
    $date = facilitySearchDate();

    // 40 <= 5 * 5 gagal, jadi tersingkir oleh prefilter sebelum evaluate().
    facilitySearchCandidate(['name' => 'Ruang Besar', 'capacity' => 40]);
    $small = facilitySearchCandidate(['name' => 'Ruang Kecil', 'capacity' => 20]);

    $this->get('/facilities?'.http_build_query(facilitySearchQuery($date, ['participants' => 5])))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $small->id)
            ->where('availability.participants', 5)
            ->where('availability.available_count', 1)
            ->where('availability.total_candidates', 1)
        );
});

test('catalog search applies the weekly quota only for the logged in user', function () {
    $date = facilitySearchDate();
    $user = User::factory()->create();

    $facility = facilitySearchCandidate(['name' => 'Ruang Kuota', 'weekly_quota' => 1]);

    Reservation::factory()->approved()->create([
        'facility_id' => $facility->id,
        'user_id' => $user->id,
        'service_date' => $date,
        'starts_at' => CarbonImmutable::parse($date.' 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($date.' 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $query = '/facilities?'.http_build_query(facilitySearchQuery($date));

    $this->get($query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $facility->id)
            ->where('availability.available_count', 1)
        );

    $this->actingAs($user)
        ->get($query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 0)
            ->where('availability.available_count', 0)
            ->where('availability.total_candidates', 1)
        );
});

test('an incomplete search window keeps the normal catalog and flags the props as invalid', function () {
    $date = facilitySearchDate();

    facilitySearchCandidate(['name' => 'Ruang Satu']);
    facilitySearchCandidate(['name' => 'Ruang Dua']);

    $this->get('/facilities?'.http_build_query(['date' => $date]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 2)
            ->where('availability.invalid', true)
        );

    $this->get('/facilities?'.http_build_query(facilitySearchQuery($date, ['ends_at' => '08:00'])))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 2)
            ->where('availability.invalid', true)
        );
});

test('the catalog without a search window keeps the previous behavior', function () {
    $newest = facilitySearchCandidate(['name' => 'Ruang Aktif Baru']);
    Facility::factory()->inactive()->create(['name' => 'Ruang Arsip']);

    $this->get('/facilities')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('availability', null)
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $newest->id)
            ->where('filters.date', '')
            ->where('filters.starts_at', '')
            ->where('filters.ends_at', '')
            ->where('filters.participants', '')
        );
});

test('catalog search pagination keeps the window query string', function () {
    $date = facilitySearchDate();

    foreach (range(1, 10) as $index) {
        facilitySearchCandidate(['name' => sprintf('Ruang A%02d', $index)]);
    }

    $response = $this->get('/facilities?'.http_build_query(
        facilitySearchQuery($date, ['page' => 2]),
    ));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('facilities.data', 1)
        ->where('facilities.data.0.name', 'Ruang A10')
        ->where('facilities.current_page', 2)
        ->where('facilities.total', 10)
        ->where('availability.available_count', 10)
        ->where('availability.total_candidates', 10)
    );

    $page = $response->viewData('page');
    $paginationUrls = array_filter(array_column($page['props']['facilities']['links'], 'url'));

    expect($paginationUrls)->not->toBeEmpty();
    expect(collect($paginationUrls)->contains(
        fn (string $url): bool => str_contains($url, 'date='.$date)
            && str_contains($url, 'starts_at=09')
            && str_contains($url, 'ends_at=11')
            && str_contains($url, 'participants=10'),
    ))->toBeTrue();
});
