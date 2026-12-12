<?php

use App\Models\BlackoutDate;
use App\Models\Canteen;
use App\Models\CanteenBlackout;
use App\Models\Facility;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = Facility::factory()->create();
    $this->canteen = Canteen::factory()->create();
    $this->staff = User::factory()->create(['name' => 'Staf Internal']);
});

/**
 * Blackout ruangan dari waktu lokal (WIB), disimpan sebagai UTC.
 */
function makePublicFacilityBlackout(Facility $facility, User $staff, string $title, string $startsAtLocal, string $endsAtLocal): BlackoutDate
{
    return BlackoutDate::factory()->create([
        'facility_id' => $facility->id,
        'title' => $title,
        'starts_at' => CarbonImmutable::parse($startsAtLocal, 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($endsAtLocal, 'Asia/Jakarta')->utc(),
        'reason' => 'Renovasi ruang',
        'created_by' => $staff->id,
    ]);
}

/**
 * Blackout kantin dari waktu lokal (WIB), disimpan sebagai UTC.
 */
function makePublicCanteenBlackout(Canteen $canteen, User $staff, string $title, string $startsAtLocal, string $endsAtLocal): CanteenBlackout
{
    return CanteenBlackout::factory()->create([
        'canteen_id' => $canteen->id,
        'title' => $title,
        'starts_at' => CarbonImmutable::parse($startsAtLocal, 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($endsAtLocal, 'Asia/Jakarta')->utc(),
        'reason' => 'Renovasi dapur',
        'created_by' => $staff->id,
    ]);
}

test('the facility detail page lists ongoing and upcoming blackouts ordered by start time', function () {
    $ongoing = makePublicFacilityBlackout($this->facility, $this->staff, 'Penutupan Berlangsung', '2026-12-01 07:00', '2026-12-01 09:00');
    $soon = makePublicFacilityBlackout($this->facility, $this->staff, 'Blackout Terdekat', '2026-12-03 08:00', '2026-12-03 17:00');
    $later = makePublicFacilityBlackout($this->facility, $this->staff, 'Blackout Berikutnya', '2026-12-10 08:00', '2026-12-11 17:00');

    $this->get('/facilities/'.$this->facility->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Show')
            ->has('facility.upcoming_blackouts', 3)
            ->where('facility.upcoming_blackouts.0.id', $ongoing->id)
            ->where('facility.upcoming_blackouts.0.title', 'Penutupan Berlangsung')
            ->where('facility.upcoming_blackouts.0.is_ongoing', true)
            ->where('facility.upcoming_blackouts.0.date_range_label', '01 Des 2026, 07:00 – 09:00 WIB')
            ->where('facility.upcoming_blackouts.1.id', $soon->id)
            ->where('facility.upcoming_blackouts.1.is_ongoing', false)
            ->where('facility.upcoming_blackouts.1.date_range_label', '03 Des 2026, 08:00 – 17:00 WIB')
            ->where('facility.upcoming_blackouts.2.id', $later->id)
            ->where('facility.upcoming_blackouts.2.is_ongoing', false)
            ->where('facility.upcoming_blackouts.2.date_range_label', '10 Des 2026, 08:00 – 11 Des 2026, 17:00 WIB'));
});

test('the facility detail page excludes past and far-future blackouts and caps the list at five', function () {
    makePublicFacilityBlackout($this->facility, $this->staff, 'Sudah Berakhir', '2026-11-29 08:00', '2026-11-29 09:00');
    makePublicFacilityBlackout($this->facility, $this->staff, 'Terlalu Jauh', '2027-01-05 08:00', '2027-01-05 09:00');

    $expectedTitles = [];

    foreach (range(11, 5) as $day) {
        $title = 'Blackout Tanggal '.$day;
        makePublicFacilityBlackout($this->facility, $this->staff, $title, "2026-12-{$day} 08:00", "2026-12-{$day} 09:00");

        if ($day <= 9) {
            array_unshift($expectedTitles, $title);
        }
    }

    $this->get('/facilities/'.$this->facility->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Show')
            ->has('facility.upcoming_blackouts', 5)
            ->where('facility.upcoming_blackouts', fn ($blackouts) => collect($blackouts)
                ->pluck('title')
                ->values()
                ->all() === $expectedTitles));
});

test('the canteen detail page lists upcoming blackouts with the same rules', function () {
    $ongoing = makePublicCanteenBlackout($this->canteen, $this->staff, 'Kantin Tutup Berlangsung', '2026-12-01 07:00', '2026-12-01 10:00');
    $soon = makePublicCanteenBlackout($this->canteen, $this->staff, 'Kantin Tutup Terdekat', '2026-12-05 08:00', '2026-12-06 17:00');
    makePublicCanteenBlackout($this->canteen, $this->staff, 'Kantin Sudah Lewat', '2026-11-28 08:00', '2026-11-28 09:00');
    makePublicCanteenBlackout($this->canteen, $this->staff, 'Kantin Terlalu Jauh', '2027-01-10 08:00', '2027-01-10 09:00');

    $this->get('/canteens/'.$this->canteen->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Canteens/Show')
            ->has('canteen.upcoming_blackouts', 2)
            ->where('canteen.upcoming_blackouts.0.id', $ongoing->id)
            ->where('canteen.upcoming_blackouts.0.is_ongoing', true)
            ->where('canteen.upcoming_blackouts.0.date_range_label', '01 Des 2026, 07:00 – 10:00 WIB')
            ->where('canteen.upcoming_blackouts.1.id', $soon->id)
            ->where('canteen.upcoming_blackouts.1.is_ongoing', false)
            ->where('canteen.upcoming_blackouts.1.date_range_label', '05 Des 2026, 08:00 – 06 Des 2026, 17:00 WIB'));
});

test('public upcoming blackout payloads do not expose created_by or internal staff data', function () {
    makePublicFacilityBlackout($this->facility, $this->staff, 'Penutupan Fasilitas', '2026-12-03 08:00', '2026-12-03 09:00');
    makePublicCanteenBlackout($this->canteen, $this->staff, 'Penutupan Kantin', '2026-12-03 08:00', '2026-12-03 09:00');

    $expectedKeys = ['date_range_label', 'id', 'is_ongoing', 'reason', 'title'];
    $onlyPublicKeys = fn ($blackouts) => collect($blackouts)->every(
        fn ($blackout) => collect($blackout)->keys()->sort()->values()->all() === $expectedKeys
    );

    $this->get('/facilities/'.$this->facility->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Show')
            ->has('facility.upcoming_blackouts', 1)
            ->where('facility.upcoming_blackouts', $onlyPublicKeys));

    $this->get('/canteens/'.$this->canteen->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Canteens/Show')
            ->has('canteen.upcoming_blackouts', 1)
            ->where('canteen.upcoming_blackouts', $onlyPublicKeys));
});
