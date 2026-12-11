<?php

use App\Models\Facility;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('facility-search:127.0.0.1');
});

/**
 * Fasilitas ruang kelas dengan jam operasional harian 07:00-21:00.
 */
function throttleSearchFacility(): Facility
{
    $facility = Facility::factory()->classroom()->create(['capacity' => 40]);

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
 * Query string katalog dengan window pencarian lengkap.
 *
 * @return array<string, string|int>
 */
function throttleSearchWindowParams(): array
{
    return [
        'date' => CarbonImmutable::now('Asia/Jakarta')->addDays(3)->toDateString(),
        'starts_at' => '09:00',
        'ends_at' => '11:00',
        'participants' => 10,
    ];
}

test('catalog requests with a complete window are throttled after the limit', function () {
    config(['booking.rate_limits.facility_search' => 3]);

    throttleSearchFacility();
    $url = '/facilities?'.http_build_query(throttleSearchWindowParams());

    foreach (range(1, 3) as $attempt) {
        $this->get($url)->assertOk();
    }

    $this->get($url)->assertStatus(429);
});

test('catalog requests without a window are never throttled', function () {
    config(['booking.rate_limits.facility_search' => 3]);

    throttleSearchFacility();

    foreach (range(1, 5) as $attempt) {
        $this->get('/facilities')->assertOk();
    }
});

test('the facility search bucket does not consume the availability bucket', function () {
    config(['booking.rate_limits.facility_search' => 3]);

    $facility = throttleSearchFacility();
    $window = throttleSearchWindowParams();
    $url = '/facilities?'.http_build_query($window);

    foreach (range(1, 4) as $attempt) {
        $this->get($url);
    }

    $this->get('/availability?'.http_build_query([
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => $window['date'],
        'participants' => 10,
    ]))->assertOk();
});
