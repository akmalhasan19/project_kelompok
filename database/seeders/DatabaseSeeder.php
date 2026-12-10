<?php

namespace Database\Seeders;

use App\Models\Facility;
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
            CanteenStaffSeeder::class,
        ]);

        User::factory()->admin()->create([
            'name' => 'Admin CampusSpace',
            'email' => 'admin@campusspace.test',
            'nim_nip' => 'ADMIN001',
        ]);

        $manager = User::factory()->manager()->create([
            'name' => 'Manager Gedung A',
            'email' => 'manager@campusspace.test',
            'nim_nip' => 'MANAGER001',
        ]);

        $gedungAFacilities = Facility::query()
            ->whereHas('building', fn ($query) => $query->where('code', 'GDA'))
            ->pluck('id');

        if ($gedungAFacilities->isNotEmpty()) {
            $manager->managedFacilities()->syncWithoutDetaching($gedungAFacilities->all());
        }

        User::factory()->user()->create([
            'name' => 'Mahasiswa Demo',
            'email' => 'user@campusspace.test',
            'nim_nip' => '2024001001',
        ]);
    }
}
