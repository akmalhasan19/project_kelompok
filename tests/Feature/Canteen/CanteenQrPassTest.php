<?php

use App\Enums\ReservationStatus;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Reservasi kantin 2 Desember 2026 pukul 10:00–10:30 WIB milik user tertentu.
 *
 * @param  array<string, mixed>  $overrides
 */
function qrPassReservation(User $owner, array $overrides = []): Reservation
{
    $canteen = Canteen::factory()->create([
        'name' => 'Kantin Berkah',
        'no_show_grace_minutes' => 15,
    ]);

    $table = CanteenTable::factory()->create([
        'canteen_id' => $canteen->getKey(),
        'code' => 'M-01',
        'zone' => 'Tengah',
        'seat_count' => 4,
    ]);

    $slot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->getKey(),
        'label' => '10:00–10:30',
        'start_time' => '10:00:00',
        'end_time' => '10:30:00',
    ]);

    return Reservation::factory()->canteen()->approved()->create([
        'user_id' => $owner->getKey(),
        'canteen_table_id' => $table->getKey(),
        'time_slot_id' => $slot->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
        ...$overrides,
    ]);
}

test('the owner sees a qr pass on an approved canteen booking', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $owner = User::factory()->user()->create();
    $reservation = qrPassReservation($owner);

    $this->actingAs($owner)
        ->get(route('bookings.show', $reservation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Show')
            ->where('reservation.qr_pass.code', $reservation->code)
            ->where('reservation.qr_pass.pin', $reservation->check_in_pin)
            ->where('reservation.qr_pass.payload', fn ($payload) => is_string($payload)
                && preg_match('/^CSQR1\.[0-9a-f]{64}\.[0-9a-f]{16}$/', $payload) === 1)
            ->where('reservation.qr_pass.window_start_local', '09:30')
            ->where('reservation.qr_pass.window_end_local', '10:15')
            ->where('reservation.qr_pass.is_active_table_claim', false)
            ->where('reservation.qr_pass.checked_in_by_name', null)
            ->where('permissions.can_check_in', false)
            ->where('permissions.check_in_blocked_reason', fn ($reason) => is_string($reason)
                && str_contains($reason, 'QR Pass'))
        );
});

test('a checked-in owner sees an active table claim on the qr pass', function () {
    $this->travelTo(Carbon::parse('2026-12-02 10:05', 'Asia/Jakarta'));

    $owner = User::factory()->user()->create();
    $staff = User::factory()->canteenStaff()->create(['name' => 'Penjaga Berkah']);

    $reservation = qrPassReservation($owner, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'checked_in_by' => $staff->getKey(),
        'check_in_method' => 'qr_scan',
    ]);

    $this->actingAs($owner)
        ->get(route('bookings.show', $reservation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('reservation.qr_pass.is_active_table_claim', true)
            ->where('reservation.qr_pass.checked_in_by_name', 'Penjaga Berkah')
            ->where('reservation.qr_pass.check_in_method', 'qr_scan')
            ->where('permissions.can_check_in', false)
        );
});

test('room bookings do not receive a qr pass', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $owner = User::factory()->user()->create();
    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $owner->getKey(),
        'facility_id' => makeAvailabilityFacility()->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($owner)
        ->get(route('bookings.show', $reservation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('reservation.qr_pass', null)
            ->where('permissions.can_check_in', true)
        );
});

test('the booking list flags upcoming canteen bookings with a qr pass', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $owner = User::factory()->user()->create();
    $reservation = qrPassReservation($owner);

    $this->actingAs($owner)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Index')
            ->where('reservations.data.0.id', $reservation->id)
            ->where('reservations.data.0.has_qr_pass', true)
            ->where('summary.nearest_reservation.id', $reservation->id)
            ->where('summary.nearest_reservation.has_qr_pass', true)
        );
});

test('the booking list does not flag room bookings with a qr pass', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $owner = User::factory()->user()->create();
    Reservation::factory()->approved()->create([
        'user_id' => $owner->getKey(),
        'facility_id' => makeAvailabilityFacility()->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($owner)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('reservations.data.0.has_qr_pass', false)
            ->where('summary.nearest_reservation.has_qr_pass', false)
        );
});

test('an admin still sees the canteen check-in action on the detail page', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $owner = User::factory()->user()->create();
    $reservation = qrPassReservation($owner);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('bookings.show', $reservation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('permissions.can_check_in', true)
            ->where('permissions.check_in_blocked_reason', null)
            ->where('reservation.qr_pass.code', $reservation->code)
        );
});

test('a canteen booking past its slot no longer flags a qr pass in the list', function () {
    $this->travelTo(Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta'));

    $owner = User::factory()->user()->create();
    qrPassReservation($owner, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($owner)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('reservations.data.0.has_qr_pass', false)
        );
});
