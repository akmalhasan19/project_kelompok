<?php

namespace Database\Factories;

use App\Models\FacilityType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FacilityType>
 */
class FacilityTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Tipe '.fake()->unique()->word();

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'booking_strategy' => FacilityType::STRATEGY_INTERVAL,
            'default_buffer_minutes' => 0,
            'default_min_duration_minutes' => 30,
            'default_max_duration_minutes' => 240,
            'default_min_notice_hours' => 2,
            'default_max_advance_days' => 14,
            'default_weekly_quota' => 3,
            'requires_approval' => true,
            'requires_attachment' => false,
            'is_active' => true,
        ];
    }

    /**
     * Tipe yang mewajibkan lampiran dokumen pendukung.
     */
    public function requiresAttachment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_attachment' => true,
        ]);
    }

    /**
     * Tipe ruang kelas.
     */
    public function classroom(): static
    {
        return $this->typed('Ruang Kelas', [
            'default_buffer_minutes' => 15,
            'default_min_duration_minutes' => 60,
            'default_max_duration_minutes' => 180,
            'default_min_notice_hours' => 2,
            'default_max_advance_days' => 14,
            'default_weekly_quota' => 3,
            'requires_approval' => true,
        ]);
    }

    /**
     * Tipe laboratorium.
     */
    public function laboratory(): static
    {
        return $this->typed('Laboratorium', [
            'default_buffer_minutes' => 15,
            'default_min_duration_minutes' => 60,
            'default_max_duration_minutes' => 240,
            'default_min_notice_hours' => 4,
            'default_max_advance_days' => 14,
            'default_weekly_quota' => 2,
            'requires_approval' => true,
        ]);
    }

    /**
     * Tipe aula.
     */
    public function hall(): static
    {
        return $this->typed('Aula', [
            'default_buffer_minutes' => 30,
            'default_min_duration_minutes' => 120,
            'default_max_duration_minutes' => 480,
            'default_min_notice_hours' => 24,
            'default_max_advance_days' => 30,
            'default_weekly_quota' => 1,
            'requires_approval' => true,
        ]);
    }

    /**
     * Tipe lapangan.
     */
    public function field(): static
    {
        return $this->typed('Lapangan', [
            'default_buffer_minutes' => 0,
            'default_min_duration_minutes' => 60,
            'default_max_duration_minutes' => 240,
            'default_min_notice_hours' => 2,
            'default_max_advance_days' => 7,
            'default_weekly_quota' => 2,
            'requires_approval' => false,
        ]);
    }

    /**
     * State tipe dengan nama dan aturan default tertentu.
     *
     * @param  array<string, mixed>  $rules
     */
    protected function typed(string $name, array $rules): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'booking_strategy' => FacilityType::STRATEGY_INTERVAL,
            ...$rules,
        ]);
    }
}
