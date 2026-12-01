<?php

namespace Database\Factories;

use App\Models\Canteen;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeSlot>
 */
class TimeSlotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::createFromTime(
            fake()->numberBetween(10, 13),
            (int) fake()->randomElement([0, 30]),
        );

        return [
            'canteen_id' => Canteen::factory(),
            'label' => $start->format('H:i').'–'.$start->copy()->addMinutes(30)->format('H:i'),
            'start_time' => $start->format('H:i:s'),
            'end_time' => $start->copy()->addMinutes(30)->format('H:i:s'),
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    /**
     * Slot yang tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
