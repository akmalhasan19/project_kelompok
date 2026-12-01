<?php

namespace Database\Factories;

use App\Models\Canteen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Canteen>
 */
class CanteenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'KNT-'.fake()->unique()->numerify('###'),
            'name' => 'Kantin '.fake()->unique()->word(),
            'location' => 'Gedung '.fake()->randomElement(['A', 'B', 'C']).', Lantai '.fake()->numberBetween(1, 3),
            'open_time' => '10:00:00',
            'close_time' => '15:00:00',
            'is_active' => true,
            'no_show_grace_minutes' => 15,
            'auto_release_before_minutes' => 0,
        ];
    }

    /**
     * Kantin yang tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
