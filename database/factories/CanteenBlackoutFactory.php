<?php

namespace Database\Factories;

use App\Models\Canteen;
use App\Models\CanteenBlackout;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CanteenBlackout>
 */
class CanteenBlackoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = CarbonImmutable::now('Asia/Jakarta')->addDay()->setTime(10, 0);

        return [
            'canteen_id' => Canteen::factory(),
            'title' => 'Libur kantin',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHours(4),
            'reason' => fake()->optional()->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
