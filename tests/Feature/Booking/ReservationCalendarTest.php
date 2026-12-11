<?php

use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    $this->seed(RolePermissionSeeder::class);

    $this->owner = User::factory()->create();
    $this->facility = makeAvailabilityFacility();
    $this->facility->building->update(['name' => 'Gedung A']);
});

/**
 * Reservasi ruangan milik $owner pada 2026-12-02 10:00–11:00 WIB.
 *
 * @param  array<string, mixed>  $overrides
 */
function calendarRoomReservation(User $owner, Facility $facility, string $state, array $overrides = []): Reservation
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

/**
 * Isi file .ics dengan baris lipatan (folding) digabung kembali.
 */
function unfoldedCalendar(TestResponse $response): string
{
    return str_replace("\r\n ", '', $response->streamedContent());
}

test('the owner downloads the calendar file of an approved room reservation', function () {
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'approved');

    $response = $this->actingAs($this->owner)->get(route('bookings.calendar', $reservation->id));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/calendar')
        ->and($response->headers->get('content-disposition'))->toContain("reservasi-{$reservation->code}.ics");

    $raw = $response->streamedContent();
    $content = str_replace("\r\n ", '', $raw);

    expect($content)
        ->toContain('BEGIN:VCALENDAR')
        ->toContain('END:VCALENDAR')
        ->toContain("UID:{$reservation->code}@campusspace")
        ->toContain('DTSTART:20261202T030000Z')
        ->toContain('DTEND:20261202T040000Z')
        ->toContain("SUMMARY:{$this->facility->name} ({$reservation->code})")
        ->toContain('LOCATION:Gedung A')
        ->toContain('BEGIN:VALARM')
        ->toContain('TRIGGER:-PT30M')
        ->and($content)->not->toContain('081377788899')
        ->and(substr_count($raw, 'BEGIN:VALARM'))->toBe(1)
        ->and(preg_match('/(?<!\r)\n/', $raw))->toBe(0)
        ->and(str_ends_with($raw, "END:VCALENDAR\r\n"))->toBeTrue();
});

test('the owner downloads the calendar file of an approved canteen reservation', function () {
    $set = regressionCanteenSet();
    $set['canteen']->update(['name' => 'Kantin Pusat', 'location' => 'Lantai 1 Gedung B']);

    $reservation = Reservation::factory()->canteen()->approved()->create([
        'user_id' => $this->owner->id,
        'canteen_table_id' => $set['table']->id,
        'time_slot_id' => $set['slot']->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $response = $this->actingAs($this->owner)->get(route('bookings.calendar', $reservation->id));

    $response->assertOk();
    expect(unfoldedCalendar($response))
        ->toContain("SUMMARY:Kantin Pusat · Meja {$set['table']->code} ({$reservation->code})")
        ->toContain('LOCATION:Lantai 1 Gedung B');
});

test('a checked-in reservation can still be downloaded', function () {
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'checkedIn');

    $this->actingAs($this->owner)
        ->get(route('bookings.calendar', $reservation->id))
        ->assertOk();
});

test('reservations in other statuses cannot be downloaded', function (string $state) {
    $reservation = calendarRoomReservation($this->owner, $this->facility, $state);

    $this->actingAs($this->owner)
        ->get(route('bookings.calendar', $reservation->id))
        ->assertForbidden();
})->with(['pending', 'cancelled', 'rejected', 'draft', 'completed']);

test('a guest is redirected to the login page', function () {
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'approved');

    $this->get(route('bookings.calendar', $reservation->id))
        ->assertRedirect(route('login'));
});

test('another regular user cannot download the calendar file', function () {
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'approved');

    $this->actingAs(User::factory()->create())
        ->get(route('bookings.calendar', $reservation->id))
        ->assertForbidden();
});

test('an admin can download the calendar file of any approved reservation', function () {
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'approved');

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('bookings.calendar', $reservation->id))
        ->assertOk();
});

test('a manager of the facility can download the calendar file', function () {
    $manager = User::factory()->manager()->create();
    $this->facility->managers()->attach($manager);
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'approved');

    $this->actingAs($manager)
        ->get(route('bookings.calendar', $reservation->id))
        ->assertOk();
});

test('free text is escaped according to rfc 5545', function () {
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'approved', ['purpose' => 'Rapat, divisi; inti']);

    $response = $this->actingAs($this->owner)->get(route('bookings.calendar', $reservation->id));

    $content = unfoldedCalendar($response);

    expect($content)
        ->toContain('Tujuan: Rapat\, divisi\; inti')
        ->and($content)->not->toContain('Rapat, divisi; inti');
});

test('long lines are folded to at most 75 octets', function () {
    $purpose = str_repeat('Pembahasan panjang agenda kegiatan ', 6);
    $reservation = calendarRoomReservation($this->owner, $this->facility, 'approved', ['purpose' => $purpose]);

    $response = $this->actingAs($this->owner)->get(route('bookings.calendar', $reservation->id));
    $lines = explode("\r\n", $response->streamedContent());
    $continuations = array_filter($lines, fn (string $line): bool => str_starts_with($line, ' '));

    expect(max(array_map('strlen', $lines)))->toBeLessThanOrEqual(75)
        ->and($continuations)->not->toBeEmpty()
        ->and(unfoldedCalendar($response))->toContain(trim($purpose));
});

test('the detail page tells whether the calendar can be downloaded', function (string $state, bool $expected) {
    $reservation = calendarRoomReservation($this->owner, $this->facility, $state);

    $this->actingAs($this->owner)
        ->get(route('bookings.show', $reservation->id))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Show')
            ->where('permissions.can_download_calendar', $expected));
})->with([
    'approved' => ['approved', true],
    'checked in' => ['checkedIn', true],
    'pending' => ['pending', false],
]);
