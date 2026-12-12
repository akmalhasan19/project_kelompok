<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'building_id' => Building::factory(),
            'facility_type_id' => FacilityType::factory(),
            'code' => 'FAC-'.fake()->unique()->numerify('####'),
            'name' => 'Fasilitas '.fake()->unique()->word(),
            'description' => fake()->sentence(12),
            'capacity' => fake()->numberBetween(10, 120),
            'buffer_minutes' => null,
            'min_duration_minutes' => null,
            'max_duration_minutes' => null,
            'min_notice_hours' => null,
            'max_advance_days' => null,
            'weekly_quota' => null,
            'requires_approval' => null,
            'requires_attachment' => null,
            'is_active' => true,
        ];
    }

    /**
     * Fasilitas yang mewajibkan lampiran dokumen pendukung (override tipe).
     */
    public function requiresAttachment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_attachment' => true,
        ]);
    }

    /**
     * Fasilitas yang tidak mewajibkan lampiran dokumen pendukung (override tipe).
     */
    public function doesNotRequireAttachment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_attachment' => false,
        ]);
    }

    /**
     * Fasilitas berupa ruang kelas.
     */
    public function classroom(): static
    {
        return $this->state(fn (array $attributes): array => [
            'facility_type_id' => FacilityType::factory()->classroom(),
            'name' => 'Ruang Kelas '.fake()->unique()->numerify('###'),
            'capacity' => 40,
        ]);
    }

    /**
     * Fasilitas berupa laboratorium.
     */
    public function laboratory(): static
    {
        return $this->state(fn (array $attributes): array => [
            'facility_type_id' => FacilityType::factory()->laboratory(),
            'name' => 'Laboratorium '.fake()->unique()->word(),
            'capacity' => 30,
        ]);
    }

    /**
     * Fasilitas berupa aula.
     */
    public function hall(): static
    {
        return $this->state(fn (array $attributes): array => [
            'facility_type_id' => FacilityType::factory()->hall(),
            'name' => 'Aula '.fake()->unique()->word(),
            'capacity' => 300,
        ]);
    }

    /**
     * Fasilitas berupa lapangan.
     */
    public function field(): static
    {
        return $this->state(fn (array $attributes): array => [
            'facility_type_id' => FacilityType::factory()->field(),
            'name' => 'Lapangan '.fake()->unique()->word(),
            'capacity' => 22,
        ]);
    }

    /**
     * Fasilitas yang tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
