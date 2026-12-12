<?php

use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    $this->seed(RolePermissionSeeder::class);

    $this->owner = User::factory()->create(['nim_nip' => '2026123456']);
    $this->facility = makeAvailabilityFacility();
    $this->facility->building->update([
        'name' => 'Gedung A',
        'address' => 'Jl. Merdeka No. 1, Magelang',
    ]);
});

/**
 * Reservasi ruangan milik $owner pada 2026-12-02 10:00–11:00 WIB.
 *
 * @param  array<string, mixed>  $overrides
 */
function roomPassReservation(User $owner, Facility $facility, string $state, array $overrides = []): Reservation
{
    return Reservation::factory()->{$state}()->create([
        'user_id' => $owner->id,
        'facility_id' => $facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'purpose' => 'Diskusi proyek akhir',
        'contact_phone' => '081377788899',
        ...$overrides,
    ]);
}

test('the owner can print the room approval pass of an approved reservation', function () {
    $approver = User::factory()->admin()->create(['name' => 'Pengelola Gedung']);
    $reservation = roomPassReservation($this->owner, $this->facility, 'approved', [
        'approved_by' => $approver->id,
        'participant_count' => 12,
        'purpose' => 'Rapat koordinasi tim',
    ]);

    $this->actingAs($this->owner)
        ->get(route('bookings.pass', $reservation->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/PrintPass')
            ->where('pass.reservation_id', $reservation->id)
            ->where('pass.code', $reservation->code)
            ->where('pass.status', 'approved')
            ->where('pass.status_label', 'Disetujui')
            ->where('pass.facility_name', $this->facility->name)
            ->where('pass.facility_code', $this->facility->code)
            ->where('pass.facility_type', $this->facility->facilityType->name)
            ->where('pass.building_name', 'Gedung A')
            ->where('pass.building_address', 'Jl. Merdeka No. 1, Magelang')
            ->where('pass.service_date_label', 'Rabu, 2 Desember 2026')
            ->where('pass.time_range_label', '10:00 – 11:00 WIB')
            ->where('pass.duration_label', '1 Jam')
            ->where('pass.participant_count', 12)
            ->where('pass.purpose', 'Rapat koordinasi tim')
            ->where('pass.applicant_name', $this->owner->name)
            ->where('pass.applicant_nim_nip', '2026123456')
            ->where('pass.contact_phone', '081377788899')
            ->where('pass.approved_by_name', 'Pengelola Gedung')
            ->where('pass.approved_at_local', '01 Dec 2026, 08:00 WIB')
            ->where('pass.verification_url', fn ($url) => is_string($url)
                && str_contains($url, '/verify/room-pass/'.$reservation->id)
                && str_contains($url, 'signature='))
            ->where('pass.printed_at_local', '01 Dec 2026, 08:00 WIB')
            ->etc());
});

test('the owner can print the room approval pass of a checked-in reservation', function () {
    $reservation = roomPassReservation($this->owner, $this->facility, 'checkedIn');

    $this->actingAs($this->owner)
        ->get(route('bookings.pass', $reservation->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/PrintPass')
            ->where('pass.status', 'checked_in')
            ->where('pass.status_label', 'Check-in')
            ->where('pass.code', $reservation->code)
            ->etc());
});

test('an auto-approved reservation shows the system approver on the pass', function () {
    $reservation = roomPassReservation($this->owner, $this->facility, 'approved', [
        'approved_by' => null,
    ]);

    $this->actingAs($this->owner)
        ->get(route('bookings.pass', $reservation->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/PrintPass')
            ->where('pass.approved_by_name', 'Persetujuan Otomatis Sistem')
            ->etc());
});

test('room reservations in other statuses cannot be printed as a pass', function (string $state) {
    $reservation = roomPassReservation($this->owner, $this->facility, $state);

    $this->actingAs($this->owner)
        ->get(route('bookings.pass', $reservation->id))
        ->assertForbidden();
})->with(['pending', 'cancelled', 'rejected', 'expired', 'noShow', 'completed', 'draft']);

test('an approved canteen reservation cannot be printed as a room pass', function () {
    $set = regressionCanteenSet();
    $reservation = Reservation::factory()->canteen()->approved()->create([
        'user_id' => $this->owner->id,
        'canteen_table_id' => $set['table']->id,
        'time_slot_id' => $set['slot']->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->owner)
        ->get(route('bookings.pass', $reservation->id))
        ->assertForbidden();
});

test('another regular user cannot print the room approval pass', function () {
    $reservation = roomPassReservation($this->owner, $this->facility, 'approved');

    $this->actingAs(User::factory()->create())
        ->get(route('bookings.pass', $reservation->id))
        ->assertForbidden();
});

test('an admin can print the room approval pass of any approved reservation', function () {
    $reservation = roomPassReservation($this->owner, $this->facility, 'approved');

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('bookings.pass', $reservation->id))
        ->assertOk();
});

test('a manager of the facility can print the room approval pass', function () {
    $manager = User::factory()->manager()->create();
    $this->facility->managers()->attach($manager);
    $reservation = roomPassReservation($this->owner, $this->facility, 'approved');

    $this->actingAs($manager)
        ->get(route('bookings.pass', $reservation->id))
        ->assertOk();
});

test('a guest is redirected to the login page', function () {
    $reservation = roomPassReservation($this->owner, $this->facility, 'approved');

    $this->get(route('bookings.pass', $reservation->id))
        ->assertRedirect(route('login'));
});

test('the detail page tells whether the room pass can be printed', function (string $state, bool $expected) {
    $reservation = roomPassReservation($this->owner, $this->facility, $state);

    $this->actingAs($this->owner)
        ->get(route('bookings.show', $reservation->id))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Show')
            ->where('permissions.can_print_pass', $expected));
})->with([
    'approved room' => ['approved', true],
    'checked-in room' => ['checkedIn', true],
    'pending room' => ['pending', false],
]);

test('the detail page hides the room pass for canteen reservations', function () {
    $set = regressionCanteenSet();
    $reservation = Reservation::factory()->canteen()->approved()->create([
        'user_id' => $this->owner->id,
        'canteen_table_id' => $set['table']->id,
        'time_slot_id' => $set['slot']->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->owner)
        ->get(route('bookings.show', $reservation->id))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Show')
            ->where('permissions.can_print_pass', false));
});
