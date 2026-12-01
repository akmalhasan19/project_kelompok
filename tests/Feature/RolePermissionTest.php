<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('three roles are available after seeding', function () {
    expect(Role::pluck('name')->all())
        ->toContain('Admin', 'Manager', 'User');
});

test('initial permissions are seeded', function () {
    expect(Permission::pluck('name')->all())
        ->toContain(
            'facility.manage',
            'canteen.manage',
            'reservation.approve',
            'report.view',
            'user.manage',
            'audit.view',
        );
});

test('admin has every seeded permission', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->hasAllPermissions(RolePermissionSeeder::PERMISSIONS))->toBeTrue()
        ->and($admin->hasRole('Admin'))->toBeTrue()
        ->and($admin->can('manage-system'))->toBeTrue();
});

test('manager can approve reservations and manage facilities only', function () {
    $manager = User::factory()->manager()->create();

    expect($manager->hasRole('Manager'))->toBeTrue()
        ->and($manager->can('reservation.approve'))->toBeTrue()
        ->and($manager->can('facility.manage'))->toBeTrue()
        ->and($manager->can('report.view'))->toBeTrue()
        ->and($manager->can('user.manage'))->toBeFalse()
        ->and($manager->can('audit.view'))->toBeFalse()
        ->and($manager->can('manage-users'))->toBeFalse();
});

test('regular user has no administrative permission', function () {
    $user = User::factory()->user()->create();

    expect($user->hasRole('User'))->toBeTrue()
        ->and($user->hasAnyPermission(RolePermissionSeeder::PERMISSIONS))->toBeFalse()
        ->and($user->can('manage-facility'))->toBeFalse()
        ->and($user->can('manage-system'))->toBeFalse();
});

test('seeding roles is idempotent', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Role::count())->toBe(3)
        ->and(Permission::count())->toBe(count(RolePermissionSeeder::PERMISSIONS));
});
