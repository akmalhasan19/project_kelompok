<?php

use App\Enums\FacilityAmenity;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function amenityFacilityPayload(Building $building, FacilityType $type, array $overrides = []): array
{
    return [
        'building_id' => $building->id,
        'facility_type_id' => $type->id,
        'code' => 'LAB-AMN-01',
        'name' => 'Lab Amenitas',
        'description' => 'Laboratorium uji amenitas.',
        'capacity' => 30,
        'amenities' => [
            FacilityAmenity::Projector->value,
            FacilityAmenity::AirConditioning->value,
        ],
        'is_active' => true,
        ...$overrides,
    ];
}

function createAmenitySearchFacility(array $amenities, array $overrides = []): Facility
{
    $facility = Facility::factory()->classroom()->create([
        'capacity' => 40,
        'amenities' => $amenities,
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

test('admin can create and update a facility with valid amenities', function () {
    $admin = User::factory()->admin()->create();
    $building = Building::factory()->create();
    $type = FacilityType::factory()->laboratory()->create();

    $this->actingAs($admin)
        ->post(route('admin.facilities.store'), amenityFacilityPayload($building, $type, [
            'amenities' => ['projector', 'ac', 'projector', 'wifi'],
        ]))
        ->assertSessionHasNoErrors();

    $facility = Facility::query()->sole();

    expect($facility->amenities)->toBe(['projector', 'ac', 'wifi']);

    $this->actingAs($admin)
        ->patch(route('admin.facilities.update', $facility), amenityFacilityPayload($building, $type, [
            'amenities' => ['sound_system', 'stage'],
        ]))
        ->assertSessionHasNoErrors();

    $facility->refresh();

    expect($facility->amenities)->toBe(['sound_system', 'stage']);

    $this->actingAs($admin)
        ->get(route('admin.facilities.edit', $facility))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('facility.amenities', ['sound_system', 'stage'])
            ->has('amenityOptions', count(FacilityAmenity::cases()))
        );
});

test('invalid amenity codes are rejected with 422 validation error', function () {
    $admin = User::factory()->admin()->create();
    $building = Building::factory()->create();
    $type = FacilityType::factory()->laboratory()->create();

    $this->actingAs($admin)
        ->postJson(route('admin.facilities.store'), amenityFacilityPayload($building, $type, [
            'amenities' => ['projector', 'unknown_amenity'],
        ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['amenities.1']);

    expect(Facility::query()->count())->toBe(0);
});

test('catalog filters facilities by multiple amenities using AND semantics', function () {
    $match = Facility::factory()->create([
        'name' => 'Ruang Lengkap',
        'amenities' => ['projector', 'ac', 'wifi'],
    ]);
    Facility::factory()->create([
        'name' => 'Ruang Hanya Proyektor',
        'amenities' => ['projector'],
    ]);
    Facility::factory()->create([
        'name' => 'Ruang Hanya AC',
        'amenities' => ['ac'],
    ]);
    Facility::factory()->create([
        'name' => 'Ruang Tanpa Amenitas',
        'amenities' => null,
    ]);

    $this->get('/facilities?amenities[]=projector&amenities[]=ac')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Index')
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $match->id)
            ->where('filters.amenities', ['projector', 'ac'])
            ->has('amenityOptions', count(FacilityAmenity::cases()))
            ->where('facilities.data.0.amenities.0', [
                'value' => 'projector',
                'label' => 'Proyektor / LCD',
            ])
        );

    $this->get('/facilities?amenities=projector,ac')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $match->id)
        );
});

test('amenity filter works together with availability search filters', function () {
    $date = CarbonImmutable::now('Asia/Jakarta')->addDays(3)->toDateString();

    $availableMatch = createAmenitySearchFacility(['projector', 'ac', 'wifi'], [
        'name' => 'Ruang Cocok Tersedia',
    ]);
    $bookedMatch = createAmenitySearchFacility(['projector', 'ac'], [
        'name' => 'Ruang Cocok Terpakai',
    ]);
    createAmenitySearchFacility(['projector'], [
        'name' => 'Ruang Kurang Amenitas',
    ]);

    Reservation::factory()->approved()->create([
        'facility_id' => $bookedMatch->id,
        'service_date' => $date,
        'starts_at' => CarbonImmutable::parse($date.' 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($date.' 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $query = http_build_query([
        'amenities' => ['projector', 'ac'],
        'date' => $date,
        'starts_at' => '09:00',
        'ends_at' => '11:00',
        'participants' => 10,
    ]);

    $this->get('/facilities?'.$query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $availableMatch->id)
            ->where('availability.available_count', 1)
            ->where('availability.total_candidates', 2)
        );
});

test('facility detail page returns structured amenities ordered by enum', function () {
    $facility = Facility::factory()->create([
        'amenities' => ['wifi', 'projector', 'invalid_ignored'],
    ]);

    $this->get('/facilities/'.$facility->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Show')
            ->where('facility.amenities', [
                ['value' => 'projector', 'label' => 'Proyektor / LCD'],
                ['value' => 'wifi', 'label' => 'Wi-Fi Kampus'],
            ])
        );
});
