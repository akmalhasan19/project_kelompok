<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\OperatingHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OperatingHour>
 */
class OperatingHourFactory extends Factory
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
            'day_of_week' => fake()->numberBetween(1, 6),
            'opens_at' => '07:00:00',
            'closes_at' => '21:00:00',
            'is_closed' => false,
        ];
    }

    /**
     * Hari tutup tanpa jam operasional.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'opens_at' => '00:00:00',
            'closes_at' => '00:00:00',
            'is_closed' => true,
        ]);
    }

    /**
     * Jam operasional yang melewati tengah malam.
     */
    public function overnight(): static
    {
        return $this->state(fn (array $attributes): array => [
            'opens_at' => '20:00:00',
            'closes_at' => '02:00:00',
            'is_closed' => false,
        ]);
    }
}
