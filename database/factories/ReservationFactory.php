<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = CarbonImmutable::now((string) config('app.timezone'))->addDays(3)->setTime(10, 0);

        return [
            'code' => null,
            'user_id' => User::factory(),
            'facility_id' => Facility::factory(),
            'canteen_table_id' => null,
            'time_slot_id' => null,
            'service_date' => $start->toDateString(),
            'starts_at' => $start,
            'ends_at' => $start->addHour(),
            'status' => ReservationStatus::Pending,
            'participant_count' => 5,
            'purpose' => fake()->sentence(4),
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->numerify('08##########'),
            'buffer_before_minutes' => 0,
            'buffer_after_minutes' => 0,
            'check_in_token' => null,
            'check_in_pin' => null,
            'checked_in_by' => null,
            'check_in_method' => null,
            'expires_at' => null,
        ];
    }

    /**
     * Reservasi meja kantin dengan token verifikasi QR dan PIN yang valid.
     *
     * Meja dan slot dibuat dari factory masing-masing; pemanggil dapat
     * menimpa `canteen_table_id`/`time_slot_id` dengan kantin yang sama.
     */
    public function canteen(): static
    {
        return $this->state(fn (array $attributes): array => [
            'facility_id' => null,
            'canteen_table_id' => CanteenTable::factory(),
            'time_slot_id' => TimeSlot::factory(),
            'check_in_token' => Reservation::generateCheckInToken(),
            'check_in_pin' => Reservation::generateCheckInPin(),
        ]);
    }

    /**
     * Status draft yang belum diajukan.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Draft,
        ]);
    }

    /**
     * Menunggu persetujuan dengan hold 24 jam.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Pending,
            'expires_at' => CarbonImmutable::now('UTC')->addHours(24),
        ]);
    }

    /**
     * Reservasi yang sudah disetujui.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Approved,
            'approved_at' => CarbonImmutable::now('UTC'),
        ]);
    }

    /**
     * Reservasi yang sudah check-in.
     */
    public function checkedIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::CheckedIn,
            'approved_at' => CarbonImmutable::now('UTC')->subHour(),
            'checked_in_at' => CarbonImmutable::now('UTC'),
        ]);
    }

    /**
     * Reservasi yang dibatalkan.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Cancelled,
            'cancelled_at' => CarbonImmutable::now('UTC'),
            'cancellation_reason' => 'Dibatalkan oleh pengguna.',
        ]);
    }

    /**
     * Reservasi pending yang melewati hold.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Expired,
            'expires_at' => CarbonImmutable::now('UTC')->subHour(),
        ]);
    }

    /**
     * Reservasi yang sudah selesai.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Completed,
            'approved_at' => CarbonImmutable::now('UTC')->subHours(3),
            'checked_in_at' => CarbonImmutable::now('UTC')->subHours(2),
            'completed_at' => CarbonImmutable::now('UTC'),
        ]);
    }

    /**
     * Reservasi yang ditolak manager.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Rejected,
            'rejection_reason' => 'Jadwal bentrok dengan kegiatan kampus.',
        ]);
    }

    /**
     * Reservasi yang tidak dihadiri.
     */
    public function noShow(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::NoShow,
        ]);
    }
}
