<?php

namespace Database\Factories;

use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Building>
 */
class BuildingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'GDG-'.fake()->unique()->numerify('###'),
            'name' => 'Gedung '.fake()->randomElement(['A', 'B', 'C', 'D']),
            'address' => fake()->streetAddress(),
            'is_active' => true,
        ];
    }

    /**
     * Gedung yang tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
