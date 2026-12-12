<?php

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\FacilityType;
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
 * Payload tipe fasilitas lengkap untuk store/update.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function facilityTypeManagementPayload(array $overrides = []): array
{
    return [
        'name' => 'Ruang Seminar',
        'slug' => '',
        'default_buffer_minutes' => 15,
        'default_min_duration_minutes' => 30,
        'default_max_duration_minutes' => 240,
        'default_min_notice_hours' => 2,
        'default_max_advance_days' => 14,
        'default_weekly_quota' => 3,
        'requires_approval' => true,
        'is_active' => true,
        ...$overrides,
    ];
}

test('an admin creates a facility type with an auto-generated slug and locked interval strategy', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facility-types.store'), facilityTypeManagementPayload([
            'name' => 'Ruang Seminar Baru',
            'booking_strategy' => FacilityType::STRATEGY_TABLE_SLOT,
        ]))
        ->assertSessionHasNoErrors();

    $facilityType = FacilityType::query()->where('slug', 'ruang-seminar-baru')->first();

    expect($facilityType)->not->toBeNull()
        ->and($facilityType->name)->toBe('Ruang Seminar Baru')
        ->and($facilityType->booking_strategy)->toBe(FacilityType::STRATEGY_INTERVAL)
        ->and($facilityType->default_buffer_minutes)->toBe(15)
        ->and($facilityType->requires_approval)->toBeTrue()
        ->and(AuditLog::query()->where('action', 'facility_type.created')->where('auditable_id', $facilityType->id)->count())->toBe(1);
});

test('an admin updates a facility type and records audit', function () {
    $facilityType = FacilityType::factory()->create([
        'name' => 'Tipe Lama',
        'slug' => 'tipe-lama',
        'default_buffer_minutes' => 10,
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.facility-types.update', $facilityType), facilityTypeManagementPayload([
            'name' => 'Tipe Baru',
            'slug' => 'tipe-lama',
            'default_buffer_minutes' => 45,
            'booking_strategy' => FacilityType::STRATEGY_TABLE_SLOT,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.facility-types.edit', $facilityType));

    expect($facilityType->fresh()->name)->toBe('Tipe Baru')
        ->and($facilityType->fresh()->default_buffer_minutes)->toBe(45)
        ->and($facilityType->fresh()->booking_strategy)->toBe(FacilityType::STRATEGY_INTERVAL)
        ->and(AuditLog::query()->where('action', 'facility_type.updated')->where('auditable_id', $facilityType->id)->count())->toBe(1);
});

test('an admin archives a facility type without deleting it and records audit', function () {
    $facilityType = FacilityType::factory()->create(['is_active' => true]);

    $this->actingAs($this->admin)
        ->post(route('admin.facility-types.archive', $facilityType))
        ->assertRedirect(route('admin.facility-types.index'));

    expect(FacilityType::query()->whereKey($facilityType->getKey())->exists())->toBeTrue()
        ->and($facilityType->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('action', 'facility_type.archived')->where('auditable_id', $facilityType->id)->count())->toBe(1);
});

test('facility type store rejects a max duration below the min duration', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facility-types.store'), facilityTypeManagementPayload([
            'default_min_duration_minutes' => 120,
            'default_max_duration_minutes' => 60,
        ]))
        ->assertSessionHasErrors('default_max_duration_minutes');

    expect(FacilityType::query()->where('name', 'Ruang Seminar')->count())->toBe(0);
});

test('facility type store rejects a duplicate slug', function () {
    FacilityType::factory()->create(['slug' => 'ruang-seminar']);

    $this->actingAs($this->admin)
        ->post(route('admin.facility-types.store'), facilityTypeManagementPayload([
            'slug' => 'ruang-seminar',
        ]))
        ->assertSessionHasErrors('slug');

    expect(FacilityType::query()->where('slug', 'ruang-seminar')->count())->toBe(1);
});

test('non-admin users are forbidden from managing facility types', function () {
    $facilityType = FacilityType::factory()->create();

    $this->actingAs($this->nonAdmin)
        ->get(route('admin.facility-types.index'))
        ->assertForbidden();

    $this->actingAs($this->nonAdmin)
        ->post(route('admin.facility-types.store'), facilityTypeManagementPayload())
        ->assertForbidden();

    $this->actingAs($this->nonAdmin)
        ->patch(route('admin.facility-types.update', $facilityType), facilityTypeManagementPayload())
        ->assertForbidden();

    $this->actingAs($this->nonAdmin)
        ->post(route('admin.facility-types.archive', $facilityType))
        ->assertForbidden();
});

test('creating a facility type invalidates the facility types cache and bumps the rules version', function () {
    Cache::forever(CatalogCacheService::KEY_FACILITY_TYPES, [['id' => 999]]);
    $versionBefore = (int) Cache::get(CatalogCacheService::KEY_FACILITY_RULES_VERSION, 1);

    $this->actingAs($this->admin)
        ->post(route('admin.facility-types.store'), facilityTypeManagementPayload())
        ->assertSessionHasNoErrors();

    expect(Cache::get(CatalogCacheService::KEY_FACILITY_TYPES))->toBeNull()
        ->and((int) Cache::get(CatalogCacheService::KEY_FACILITY_RULES_VERSION, 1))->toBeGreaterThan($versionBefore);
});

test('facility type index shows default rules and facility counts', function () {
    $facilityType = FacilityType::factory()->create([
        'name' => 'Ruang Baca',
        'slug' => 'ruang-baca',
        'default_buffer_minutes' => 20,
        'default_min_duration_minutes' => 45,
        'default_max_duration_minutes' => 300,
        'default_weekly_quota' => 5,
    ]);
    Facility::factory()->create(['facility_type_id' => $facilityType->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.facility-types.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/FacilityTypes/Index')
            ->has('facilityTypes', 1)
            ->where('facilityTypes.0.slug', 'ruang-baca')
            ->where('facilityTypes.0.default_buffer_minutes', 20)
            ->where('facilityTypes.0.default_min_duration_minutes', 45)
            ->where('facilityTypes.0.default_max_duration_minutes', 300)
            ->where('facilityTypes.0.default_weekly_quota', 5)
            ->where('facilityTypes.0.facilities_count', 1)
        );
});
