<?php

namespace Database\Factories;

use App\Models\BlackoutDate;
use App\Models\Facility;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BlackoutDate>
 */
class BlackoutDateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = Carbon::now()->addDays(fake()->numberBetween(1, 14))->startOfHour();

        return [
            'facility_id' => Facility::factory(),
            'title' => 'Pemeliharaan '.fake()->word(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'reason' => fake()->sentence(8),
            'created_by' => null,
        ];
    }
}
