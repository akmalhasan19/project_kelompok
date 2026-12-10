<?php

namespace Database\Seeders;

use App\Models\Canteen;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CanteenStaffSeeder extends Seeder
{
    /**
     * Email akun demo penjaga kantin.
     */
    public const DEMO_EMAIL = 'penjaga.kantin@campusspace.test';

    /**
     * Seed akun demo penjaga kantin dan tugaskan pada kantin aktif pertama.
     */
    public function run(): void
    {
        $canteen = Canteen::query()->where('code', 'KNT-BERKAH')->first()
            ?? Canteen::query()->active()->orderBy('name')->first();

        if (! $canteen instanceof Canteen) {
            return;
        }

        $staff = User::query()->firstOrNew(['email' => self::DEMO_EMAIL]);

        $staff->forceFill([
            'name' => 'Penjaga '.$canteen->name,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'nim_nip' => 'STAFF001',
        ])->save();

        $staff->assignRole(Role::findOrCreate('CanteenStaff', 'web'));
        $staff->assignedCanteens()->syncWithoutDetaching([$canteen->getKey()]);
    }
}
