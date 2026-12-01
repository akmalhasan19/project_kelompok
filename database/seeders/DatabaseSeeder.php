<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            FacilitySeeder::class,
            CanteenSeeder::class,
        ]);

        User::factory()->admin()->create([
            'name' => 'Admin CampusSpace',
            'email' => 'admin@campusspace.test',
            'nim_nip' => null,
        ]);

        User::factory()->manager()->create([
            'name' => 'Manager Gedung A',
            'email' => 'manager@campusspace.test',
            'nim_nip' => null,
        ]);

        User::factory()->user()->create([
            'name' => 'Mahasiswa Demo',
            'email' => 'user@campusspace.test',
            'nim_nip' => '2024001001',
        ]);
    }
}
