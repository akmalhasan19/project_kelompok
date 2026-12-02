<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    /**
     * Buat atau perbarui akun Admin dari konfigurasi produksi.
     */
    public function run(): void
    {
        $email = config('app.admin_email');
        $password = config('app.admin_password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            return;
        }

        $admin = User::query()->firstOrNew(['email' => $email]);

        $admin->forceFill([
            'name' => (string) config('app.admin_name', 'Admin CampusSpace'),
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ])->save();

        $admin->assignRole(Role::findOrCreate('Admin', 'web'));
    }
}
