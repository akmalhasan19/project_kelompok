<?php

namespace Database\Factories;

use App\Models\Canteen;
use App\Models\CanteenTable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CanteenTable>
 */
class CanteenTableFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'canteen_id' => Canteen::factory(),
            'code' => 'M-'.fake()->unique()->numerify('###'),
            'seat_count' => fake()->randomElement([2, 4, 6]),
            'zone' => fake()->randomElement(['Dekat Jendela', 'Tengah', 'Dekat Pintu', 'Outdoor']),
            'is_active' => true,
        ];
    }

    /**
     * Meja dua kursi.
     */
    public function twoSeats(): static
    {
        return $this->state(fn (array $attributes): array => ['seat_count' => 2]);
    }

    /**
     * Meja empat kursi.
     */
    public function fourSeats(): static
    {
        return $this->state(fn (array $attributes): array => ['seat_count' => 4]);
    }

    /**
     * Meja enam kursi.
     */
    public function sixSeats(): static
    {
        return $this->state(fn (array $attributes): array => ['seat_count' => 6]);
    }

    /**
     * Meja yang tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
