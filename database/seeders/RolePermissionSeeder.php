<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permission awal yang dipakai MVP.
     *
     * @var array<int, string>
     */
    public const PERMISSIONS = [
        'facility.manage',
        'canteen.manage',
        'canteen.verify',
        'canteen.checkin',
        'reservation.approve',
        'report.view',
        'user.manage',
        'audit.view',
    ];

    /**
     * Permission yang melekat pada setiap role.
     *
     * @var array<string, array<int, string>>
     */
    public const ROLE_PERMISSIONS = [
        'Admin' => self::PERMISSIONS,
        'Manager' => ['facility.manage', 'reservation.approve', 'report.view'],
        'CanteenStaff' => ['canteen.verify', 'canteen.checkin'],
        'User' => [],
    ];

    /**
     * Seed roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
