<?php

use App\Models\AuditLog;
use App\Models\Building;
use App\Models\Facility;
use App\Models\User;
use App\Services\CatalogCacheService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->nonAdmin = User::factory()->user()->create();
});

/**
 * Payload gedung lengkap untuk store/update.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function buildingManagementPayload(array $overrides = []): array
{
    return [
        'code' => 'GDG-C',
        'name' => 'Gedung C',
        'address' => 'Jl. Kampus No. 3',
        'is_active' => true,
        ...$overrides,
    ];
}

test('an admin creates a building with an uppercased code and an audit record', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.buildings.store'), buildingManagementPayload(['code' => 'gdg-c']))
        ->assertSessionHasNoErrors();

    $building = Building::query()->where('code', 'GDG-C')->first();

    expect($building)->not->toBeNull()
        ->and($building->name)->toBe('Gedung C')
        ->and($building->address)->toBe('Jl. Kampus No. 3')
        ->and($building->is_active)->toBeTrue()
        ->and(AuditLog::query()->where('action', 'building.created')->where('auditable_id', $building->id)->count())->toBe(1);
});

test('an admin updates a building keeping its own code and records audit', function () {
    $building = Building::factory()->create([
        'code' => 'GDG-LAMA',
        'name' => 'Gedung Lama',
        'address' => 'Alamat lama',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.buildings.update', $building), [
            'code' => 'GDG-LAMA',
            'name' => 'Gedung Baru',
            'address' => 'Alamat baru',
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.buildings.edit', $building));

    expect($building->fresh()->name)->toBe('Gedung Baru')
        ->and($building->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('action', 'building.updated')->where('auditable_id', $building->id)->count())->toBe(1);
});

test('an admin archives a building without deleting it and records audit', function () {
    $building = Building::factory()->create(['is_active' => true]);

    $this->actingAs($this->admin)
        ->post(route('admin.buildings.archive', $building))
        ->assertRedirect(route('admin.buildings.index'));

    expect($building->fresh())->not->toBeNull()
        ->and($building->fresh()->is_active)->toBeFalse()
        ->and($building->fresh()->trashed())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'building.archived')->where('auditable_id', $building->id)->count())->toBe(1);
});

test('building store rejects a duplicate code', function () {
    Building::factory()->create(['code' => 'GDG-DUP']);

    $this->actingAs($this->admin)
        ->post(route('admin.buildings.store'), buildingManagementPayload(['code' => 'gdg-dup']))
        ->assertSessionHasErrors('code');

    expect(Building::query()->where('code', 'GDG-DUP')->count())->toBe(1);
});

test('non-admin users are forbidden from managing buildings', function () {
    $building = Building::factory()->create();

    $this->actingAs($this->nonAdmin)
        ->get(route('admin.buildings.index'))
        ->assertForbidden();

    $this->actingAs($this->nonAdmin)
        ->post(route('admin.buildings.store'), buildingManagementPayload())
        ->assertForbidden();

    $this->actingAs($this->nonAdmin)
        ->patch(route('admin.buildings.update', $building), buildingManagementPayload())
        ->assertForbidden();

    $this->actingAs($this->nonAdmin)
        ->post(route('admin.buildings.archive', $building))
        ->assertForbidden();
});

test('creating a building invalidates the buildings catalog cache', function () {
    Cache::forever(CatalogCacheService::KEY_BUILDINGS, [['id' => 999]]);

    $this->actingAs($this->admin)
        ->post(route('admin.buildings.store'), buildingManagementPayload())
        ->assertSessionHasNoErrors();

    expect(Cache::get(CatalogCacheService::KEY_BUILDINGS))->toBeNull();
});

test('building index filters by keyword and status with facility counts', function () {
    $building = Building::factory()->create([
        'name' => 'Gedung Anggrek',
        'is_active' => true,
    ]);
    Facility::factory()->create(['building_id' => $building->id, 'is_active' => true]);
    Facility::factory()->create(['building_id' => $building->id, 'is_active' => false]);
    Building::factory()->create(['name' => 'Gedung Flamboyan', 'is_active' => false]);

    $this->actingAs($this->admin)
        ->get(route('admin.buildings.index', ['q' => 'Anggrek']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Buildings/Index')
            ->has('buildings.data', 1)
            ->where('buildings.data.0.name', 'Gedung Anggrek')
            ->where('buildings.data.0.facilities_count', 2)
            ->where('buildings.data.0.active_facilities_count', 1)
            ->where('filters.q', 'Anggrek')
        );

    $this->actingAs($this->admin)
        ->get(route('admin.buildings.index', ['status' => 'archived']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Buildings/Index')
            ->has('buildings.data', 1)
            ->where('buildings.data.0.name', 'Gedung Flamboyan')
            ->where('filters.status', 'archived')
        );
});
