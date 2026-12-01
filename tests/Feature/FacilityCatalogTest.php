<?php

use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityType;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests only see active facilities in the catalog', function () {
    $active = Facility::factory()->create(['name' => 'Ruang Aktif']);
    Facility::factory()->inactive()->create(['name' => 'Ruang Arsip']);

    $this->get('/facilities')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Index')
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $active->id)
            ->has('buildings')
            ->has('types')
        );
});

test('the catalog filters by search, type, building, and minimum capacity', function () {
    $building = Building::factory()->create(['code' => 'GDG-A']);
    $type = FacilityType::factory()->laboratory()->create(['slug' => 'laboratorium']);
    $match = Facility::factory()->create([
        'building_id' => $building->id,
        'facility_type_id' => $type->id,
        'name' => 'Lab Jaringan',
        'code' => 'LAB-J',
        'capacity' => 40,
    ]);
    Facility::factory()->create([
        'name' => 'Ruang Kecil',
        'capacity' => 10,
    ]);

    $this->get('/facilities?q=Jaringan&type=laboratorium&building=GDG-A&capacity=30')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $match->id)
            ->where('filters.q', 'Jaringan')
        );
});

test('the catalog page uses eager loading instead of querying per card', function () {
    Facility::factory()->count(6)->create();

    DB::enableQueryLog();
    $this->get('/facilities')->assertOk();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $facilityQueries = collect($queries)
        ->filter(fn (array $query) => str_contains($query['query'], 'from "facilities"'))
        ->count();

    // Query daftar + query count paginator, tanpa query tambahan per kartu.
    expect($facilityQueries)->toBeLessThanOrEqual(3);
});

test('the detail page shows images, hours, and resolved booking rules', function () {
    $facility = Facility::factory()->classroom()->create([
        'name' => 'Ruang Kelas A-201',
        'capacity' => 40,
    ]);

    $facility->images()->create([
        'path' => 'facilities/demo/aula.png',
        'alt_text' => 'Foto ruang',
        'sort_order' => 0,
        'is_cover' => true,
    ]);

    foreach (range(1, 5) as $day) {
        $facility->operatingHours()->create([
            'day_of_week' => $day,
            'opens_at' => '07:00',
            'closes_at' => '21:00',
        ]);
    }

    $this->get('/facilities/'.$facility->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Show')
            ->where('facility.id', $facility->id)
            ->where('facility.name', 'Ruang Kelas A-201')
            ->where('facility.capacity', 40)
            ->has('facility.images', 1)
            ->has('facility.hours', 7)
            ->where('facility.hours.1.is_closed', false)
            ->where('facility.hours.0.is_closed', true)
            ->where('facility.rules.buffer_minutes', 15)
            ->where('facility.rules.min_notice_hours', 2)
            ->where('facility.rules.max_advance_days', 14)
            ->where('facility.rules.requires_approval', true)
        );
});

test('archived facilities return 404 on the detail page', function () {
    $facility = Facility::factory()->inactive()->create();

    $this->get('/facilities/'.$facility->id)->assertNotFound();
});

test('a missing facility returns 404', function () {
    $this->get('/facilities/9999')->assertNotFound();
});
