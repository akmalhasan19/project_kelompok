<?php

use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->building = Building::factory()->create(['code' => 'GDG-A']);
    $this->type = FacilityType::factory()->laboratory()->create(['slug' => 'laboratorium']);
});

function facilityPayload(Building $building, FacilityType $type, array $overrides = []): array
{
    return [
        'building_id' => $building->id,
        'facility_type_id' => $type->id,
        'code' => 'LAB-01',
        'name' => 'Lab Komputer',
        'description' => 'Laboratorium komputer.',
        'capacity' => 30,
        'buffer_minutes' => null,
        'min_duration_minutes' => null,
        'max_duration_minutes' => null,
        'min_notice_hours' => null,
        'max_advance_days' => null,
        'weekly_quota' => null,
        'requires_approval' => null,
        'is_active' => true,
        ...$overrides,
    ];
}

test('an admin can create a facility', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facilities.store'), facilityPayload($this->building, $this->type))
        ->assertSessionHasNoErrors();

    $facility = Facility::query()->sole();

    expect($facility->code)->toBe('LAB-01')
        ->and($facility->name)->toBe('Lab Komputer')
        ->and($facility->capacity)->toBe(30)
        ->and($facility->is_active)->toBeTrue();

    $this->actingAs($this->admin)
        ->get(route('admin.facilities.edit', $facility))
        ->assertOk();
});

test('facility codes are validated per building', function () {
    Facility::factory()->for($this->building)->create(['code' => 'LAB-01']);

    $this->actingAs($this->admin)
        ->post(route('admin.facilities.store'), facilityPayload($this->building, $this->type, ['code' => 'lab-01']))
        ->assertSessionHasErrors('code');

    $otherBuilding = Building::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.facilities.store'), facilityPayload($otherBuilding, $this->type, [
            'code' => 'LAB-01',
        ]))
        ->assertSessionHasNoErrors();

    expect(Facility::query()->where('code', 'LAB-01')->count())->toBe(2);
});

test('invalid rule combinations are rejected', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facilities.store'), facilityPayload($this->building, $this->type, [
            'min_duration_minutes' => 120,
            'max_duration_minutes' => 60,
            'capacity' => 0,
        ]))
        ->assertSessionHasErrors(['max_duration_minutes', 'capacity']);

    expect(Facility::query()->count())->toBe(0);
});

test('an admin can update a facility and its rule overrides', function () {
    $facility = Facility::factory()->create(['name' => 'Nama Lama']);

    $this->actingAs($this->admin)
        ->patch(route('admin.facilities.update', $facility), facilityPayload($this->building, $this->type, [
            'name' => 'Nama Baru',
            'buffer_minutes' => 20,
            'weekly_quota' => 2,
            'requires_approval' => false,
        ]))
        ->assertSessionHasNoErrors();

    $facility->refresh();

    expect($facility->name)->toBe('Nama Baru')
        ->and($facility->buffer_minutes)->toBe(20)
        ->and($facility->weekly_quota)->toBe(2)
        ->and($facility->requires_approval)->toBeFalse();
});

test('an admin can archive a facility without deleting its relations', function () {
    $facility = Facility::factory()->create();
    $facility->operatingHours()->create([
        'day_of_week' => 1,
        'opens_at' => '08:00',
        'closes_at' => '17:00',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.facilities.archive', $facility))
        ->assertSessionHasNoErrors();

    expect($facility->refresh()->is_active)->toBeFalse()
        ->and($facility->operatingHours()->count())->toBe(1)
        ->and(Facility::query()->whereKey($facility->id)->exists())->toBeTrue();

    $this->get('/facilities/'.$facility->id)->assertNotFound();
});

test('the admin create page exposes building and type options', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.facilities.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Facilities/Form')
            ->where('facility', null)
            ->has('buildings', 1)
            ->has('types', 1)
            ->has('hours', 0)
        );
});

test('the admin edit page loads hours, images, and blackouts', function () {
    $facility = Facility::factory()->create();

    $facility->operatingHours()->create([
        'day_of_week' => 1,
        'opens_at' => '08:00',
        'closes_at' => '17:00',
    ]);

    $facility->images()->create([
        'path' => 'facilities/demo/edit.png',
        'sort_order' => 0,
        'is_cover' => true,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.facilities.edit', $facility))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Facilities/Form')
            ->where('facility.id', $facility->id)
            ->has('hours', 7)
            ->has('images', 1)
            ->has('blackouts', 0)
        );
});

test('the admin index filters facilities and paginates', function () {
    $match = Facility::factory()->create([
        'building_id' => $this->building->id,
        'facility_type_id' => $this->type->id,
        'name' => 'Lab Komputer',
    ]);
    Facility::factory()->create(['name' => 'Ruang Lain']);
    Facility::factory()->inactive()->create(['name' => 'Ruang Arsip']);

    $this->actingAs($this->admin)
        ->get(route('admin.facilities.index', ['type' => 'laboratorium', 'building' => 'GDG-A']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Facilities/Index')
            ->has('facilities.data', 1)
            ->where('facilities.data.0.id', $match->id)
        );

    $this->actingAs($this->admin)
        ->get(route('admin.facilities.index', ['status' => 'archived']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('facilities.data', 1)
            ->where('facilities.data.0.name', 'Ruang Arsip')
        );
});

test('non admin users cannot manage facilities', function () {
    $facility = Facility::factory()->create();
    $user = User::factory()->user()->create();
    $manager = User::factory()->manager()->create();

    foreach ([$user, $manager] as $actor) {
        $this->actingAs($actor)->get(route('admin.facilities.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.facilities.create'))->assertForbidden();
        $this->actingAs($actor)->post(route('admin.facilities.store'), facilityPayload($this->building, $this->type))->assertForbidden();
        $this->actingAs($actor)->patch(route('admin.facilities.update', $facility), facilityPayload($this->building, $this->type))->assertForbidden();
        $this->actingAs($actor)->post(route('admin.facilities.archive', $facility))->assertForbidden();
    }

    expect($facility->refresh()->is_active)->toBeTrue();
});

test('guests are redirected to login from admin facility routes', function () {
    $this->get(route('admin.facilities.index'))->assertRedirect('/login');
    $this->get(route('admin.facilities.create'))->assertRedirect('/login');
});
