<?php

use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\RoomApprovalPassService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    $this->seed(RolePermissionSeeder::class);

    $this->owner = User::factory()->create([
        'nim_nip' => '2026123456',
        'phone' => '081377788899',
    ]);
    $this->facility = makeAvailabilityFacility();
});

/**
 * Reservasi ruangan milik $owner pada 2026-12-02 10:00–11:00 WIB.
 *
 * @param  array<string, mixed>  $overrides
 */
function roomPassVerificationReservation(User $owner, Facility $facility, string $state, array $overrides = []): Reservation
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

test('a guest can verify an approved or checked-in room pass through the signed url', function (string $state) {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, $state);
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);

    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/VerifyRoomPass')
            ->where('verification.code', $reservation->code)
            ->where('verification.validity_badge', 'valid')
            ->where('verification.is_valid', true)
            ->etc());
})->with([
    'approved' => ['approved'],
    'checked-in' => ['checkedIn'],
]);

test('an unsigned room pass verification url is rejected', function () {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, 'approved');

    $this->get(route('room-pass.verify', $reservation->id))
        ->assertForbidden();
});

test('a room pass verification url with a tampered signature is rejected', function () {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, 'approved');
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);
    $tamperedUrl = (string) preg_replace('/signature=[^&]+/', 'signature=tampered', $signedUrl);

    expect($tamperedUrl)->not->toBe($signedUrl);

    $this->get($tamperedUrl)
        ->assertForbidden();
});

test('a room pass verification url cannot be reused for another reservation id', function () {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, 'approved');
    $otherReservation = roomPassVerificationReservation($this->owner, $this->facility, 'approved');
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);
    $tamperedUrl = str_replace(
        '/verify/room-pass/'.$reservation->id,
        '/verify/room-pass/'.$otherReservation->id,
        $signedUrl,
    );

    expect($tamperedUrl)->not->toBe($signedUrl);

    $this->get($tamperedUrl)
        ->assertForbidden();
});

test('a guest still sees an invalid badge for a room reservation that is no longer valid', function (string $state) {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, $state);
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);

    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/VerifyRoomPass')
            ->where('verification.validity_badge', 'invalid')
            ->where('verification.is_valid', false)
            ->etc());
})->with([
    'cancelled' => ['cancelled'],
    'rejected' => ['rejected'],
    'no-show' => ['noShow'],
    'expired' => ['expired'],
    'pending' => ['pending'],
    'draft' => ['draft'],
]);

test('a completed room reservation is reported as ended on the verification page', function () {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, 'completed');
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);

    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/VerifyRoomPass')
            ->where('verification.validity_badge', 'ended')
            ->where('verification.is_valid', false)
            ->etc());
});

test('an approved room reservation whose schedule has ended is reported as ended', function () {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, 'approved', [
        'service_date' => '2026-12-01',
        'starts_at' => CarbonImmutable::parse('2026-12-01 06:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-01 07:00', 'Asia/Jakarta')->utc(),
    ]);
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);

    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/VerifyRoomPass')
            ->where('verification.validity_badge', 'ended')
            ->where('verification.is_valid', false)
            ->etc());
});

test('a canteen reservation is not found on the room pass verification endpoint', function () {
    $set = regressionCanteenSet();
    $reservation = Reservation::factory()->canteen()->approved()->create([
        'user_id' => $this->owner->id,
        'canteen_table_id' => $set['table']->id,
        'time_slot_id' => $set['slot']->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);

    $this->get($signedUrl)
        ->assertNotFound();
});

test('the public verification payload does not expose sensitive applicant fields', function () {
    $reservation = roomPassVerificationReservation($this->owner, $this->facility, 'approved');
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);

    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/VerifyRoomPass')
            ->where('verification.applicant_name', $this->owner->name)
            ->where('verification', fn ($verification) => collect($verification)
                ->keys()
                ->intersect(['email', 'phone', 'nim_nip', 'contact_phone'])
                ->isEmpty())
            ->etc());
});
