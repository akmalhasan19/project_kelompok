<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    config()->set('app.admin_email', 'admin@campusspace.test');
    config()->set('app.admin_password', 'rahasia-yang-panjang');
    config()->set('app.admin_name', 'Admin Produksi');
});

test('membuat akun admin terverifikasi dengan role Admin', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@campusspace.test')->firstOrFail();

    expect($admin->name)->toBe('Admin Produksi')
        ->and($admin->hasRole('Admin'))->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('rahasia-yang-panjang', $admin->password))->toBeTrue();
});

test('memperbarui password admin yang sudah ada', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->admin()->create([
        'email' => 'admin@campusspace.test',
        'password' => Hash::make('password-lama'),
    ]);

    $this->seed(AdminUserSeeder::class);

    expect(Hash::check('rahasia-yang-panjang', $admin->fresh()->password))->toBeTrue();
});

test('melewati pembuatan akun saat kredensial tidak diisi', function () {
    config()->set('app.admin_email', null);
    config()->set('app.admin_password', null);

    $this->seed(RolePermissionSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::query()->count())->toBe(0);
});
