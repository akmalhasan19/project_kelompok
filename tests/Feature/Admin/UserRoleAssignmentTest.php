<?php

use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->admin = User::factory()->admin()->create();
    $this->facilityA = makeAvailabilityFacility(['name' => 'Ruang Gedung A']);
    $this->facilityB = makeAvailabilityFacility(['name' => 'Ruang Gedung B']);
});

test('non-admin roles and guests are forbidden from user management', function () {
    $target = User::factory()->user()->create();

    $this->get(route('admin.users.index'))->assertRedirect(route('login'));

    foreach ([User::factory()->user()->create(), User::factory()->manager()->create(), User::factory()->canteenStaff()->create()] as $actor) {
        $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.edit', $target))->assertForbidden();
        $this->actingAs($actor)->patch(route('admin.users.update', $target), [
            'role' => 'Manager',
            'facility_ids' => [$this->facilityA->id],
        ])->assertForbidden();
    }

    expect($target->fresh()->hasRole('User'))->toBeTrue()
        ->and($target->managedFacilities()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'user.role_updated')->count())->toBe(0);
});

test('admin can search users and sees role and assignment counts', function () {
    $target = User::factory()->user()->create([
        'name' => 'Calon Manager',
        'email' => 'calon.manager@example.test',
        'nim_nip' => '1234567890',
    ]);
    $target->managedFacilities()->attach([$this->facilityA->id, $this->facilityB->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.users.index', ['q' => '1234567890']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')
            ->where('filters.q', '1234567890')
            ->has('users.data', 1)
            ->where('users.data.0.id', $target->id)
            ->where('users.data.0.role', 'User')
            ->where('users.data.0.managed_facilities_count', 2)
        );
});

test('admin gives Manager role with two facilities and queue becomes scoped', function () {
    $target = User::factory()->user()->create();
    $owner = User::factory()->user()->create();

    $reservationA = Reservation::factory()->pending()->create([
        'user_id' => $owner->id,
        'facility_id' => $this->facilityA->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
    ]);
    $reservationB = Reservation::factory()->pending()->create([
        'user_id' => $owner->id,
        'facility_id' => $this->facilityB->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);
    $otherFacility = makeAvailabilityFacility(['name' => 'Ruang Gedung C']);
    Reservation::factory()->pending()->create([
        'user_id' => $owner->id,
        'facility_id' => $otherFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $target), [
            'role' => 'Manager',
            'facility_ids' => [$this->facilityA->id, $this->facilityB->id],
        ])
        ->assertRedirect(route('admin.users.index'));

    $target->refresh();
    $manageableIds = Facility::query()->manageableBy($target)->pluck('id')->sort()->values()->all();

    expect($target->hasRole('Manager'))->toBeTrue()
        ->and($manageableIds)->toBe(collect([$this->facilityA->id, $this->facilityB->id])->sort()->values()->all());

    $this->actingAs($target)
        ->get(route('manager.reservations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 2)
            ->where('reservations.data.0.code', $reservationA->code)
            ->where('reservations.data.1.code', $reservationB->code)
        );
});

test('revoking Manager to User empties facility assignments', function () {
    $target = User::factory()->manager()->create();
    $target->managedFacilities()->attach([$this->facilityA->id, $this->facilityB->id]);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $target), [
            'role' => 'User',
            'facility_ids' => [$this->facilityA->id],
        ])
        ->assertRedirect(route('admin.users.index'));

    $target->refresh();

    expect($target->hasRole('User'))->toBeTrue()
        ->and($target->managedFacilities()->count())->toBe(0)
        ->and(Facility::query()->manageableBy($target)->count())->toBe(0);
});

test('revoking CanteenStaff detaches canteen pivot and re-promotion does not restore it', function () {
    $canteen = Canteen::factory()->create();
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($canteen->id);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $staff), [
            'role' => 'User',
            'facility_ids' => [],
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($staff->fresh()->assignedCanteens()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $staff), [
            'role' => 'CanteenStaff',
            'facility_ids' => [],
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($staff->fresh()->hasRole('CanteenStaff'))->toBeTrue()
        ->and($staff->assignedCanteens()->count())->toBe(0);
});

test('assigning Manager detaches existing canteen pivot', function () {
    $canteen = Canteen::factory()->create();
    $target = User::factory()->canteenStaff()->create();
    $target->assignedCanteens()->attach($canteen->id);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $target), [
            'role' => 'Manager',
            'facility_ids' => [$this->facilityA->id],
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($target->fresh()->hasRole('Manager'))->toBeTrue()
        ->and($target->assignedCanteens()->count())->toBe(0)
        ->and($target->managedFacilities()->pluck('facilities.id')->all())->toBe([$this->facilityA->id]);
});

test('role Admin payload is rejected and Admin targets are read-only', function () {
    $target = User::factory()->user()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $target), [
            'role' => 'Admin',
            'facility_ids' => [],
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $otherAdmin), [
            'role' => 'User',
            'facility_ids' => [],
        ])
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->get(route('admin.users.edit', $otherAdmin))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Form')
            ->where('isReadOnly', true)
            ->where('user.role', 'Admin')
            ->where('user.is_admin', true)
        );

    expect($target->fresh()->hasRole('User'))->toBeTrue()
        ->and($otherAdmin->fresh()->hasRole('Admin'))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.role_updated')->count())->toBe(0);
});

test('new CanteenStaff appears in canteen staff assignment options', function () {
    $canteen = Canteen::factory()->create();
    $target = User::factory()->user()->create(['name' => 'Penjaga Baru']);

    $this->actingAs($this->admin)
        ->get(route('admin.canteens.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('staffOptions', fn ($options) => collect($options)->doesntContain('id', $target->id))
        );

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $target), [
            'role' => 'CanteenStaff',
            'facility_ids' => [],
        ])
        ->assertRedirect(route('admin.users.index'));

    $this->actingAs($this->admin)
        ->get(route('admin.canteens.edit', $canteen))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('staffOptions')
            ->where('staffOptions.0.id', $target->id)
            ->where('staffOptions.0.name', 'Penjaga Baru')
        );
});

test('successful update writes exactly one audit with old and new role and pivots', function () {
    $canteen = Canteen::factory()->create();
    $target = User::factory()->canteenStaff()->create();
    $target->assignedCanteens()->attach($canteen->id);

    $this->actingAs($this->admin)
        ->patch(route('admin.users.update', $target), [
            'role' => 'Manager',
            'facility_ids' => [$this->facilityB->id, $this->facilityA->id],
        ])
        ->assertRedirect(route('admin.users.index'));

    $audit = AuditLog::query()->where('action', 'user.role_updated')->sole();

    expect($audit->user_id)->toBe($this->admin->id)
        ->and($audit->auditable_type)->toBe(User::class)
        ->and($audit->auditable_id)->toBe($target->id);

    /** @var array<string, mixed> $oldValues */
    $oldValues = $audit->old_values;
    /** @var array<string, mixed> $newValues */
    $newValues = $audit->new_values;

    expect($oldValues['role'] ?? null)->toBe('CanteenStaff')
        ->and($oldValues['canteen_ids'] ?? null)->toBe([$canteen->id])
        ->and($newValues['role'] ?? null)->toBe('Manager')
        ->and(collect($newValues['facility_ids'] ?? [])->sort()->values()->all())
        ->toBe(collect([$this->facilityA->id, $this->facilityB->id])->sort()->values()->all())
        ->and($newValues['canteen_ids'] ?? null)->toBe([]);
});
