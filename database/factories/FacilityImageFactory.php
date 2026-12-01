<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\FacilityImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FacilityImage>
 */
class FacilityImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'facility_id' => Facility::factory(),
            'path' => 'facilities/demo/'.fake()->unique()->uuid().'.jpg',
            'alt_text' => fake()->sentence(4),
            'sort_order' => fake()->numberBetween(0, 5),
            'is_cover' => false,
        ];
    }

    /**
     * Gambar cover fasilitas.
     */
    public function cover(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_cover' => true,
        ]);
    }
}
