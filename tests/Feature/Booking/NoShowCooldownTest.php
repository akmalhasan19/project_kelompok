<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\NoShowPolicyService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    $this->seed(RolePermissionSeeder::class);

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->create();
});

/**
 * Satu reservasi no-show untuk $user pada waktu lokal `Y-m-d H:i`.
 */
function seedCooldownNoShow(User $user, Facility $facility, string $startsAtLocal): Reservation
{
    $start = CarbonImmutable::parse($startsAtLocal, 'Asia/Jakarta');

    return Reservation::factory()->noShow()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => $start->toDateString(),
        'starts_at' => $start->utc(),
        'ends_at' => $start->addHour()->utc(),
    ]);
}

/**
 * Tiga no-show recent; yang terakhir 2026-11-30 10:00 WIB sehingga
 * cooldown berakhir 2026-12-07 10:00 WIB.
 */
function seedRestrictedCooldown(User $user, Facility $facility): void
{
    seedCooldownNoShow($user, $facility, '2026-11-20 10:00');
    seedCooldownNoShow($user, $facility, '2026-11-25 10:00');
    seedCooldownNoShow($user, $facility, '2026-11-30 10:00');
}

/**
 * @return array<string, mixed>
 */
function cooldownRoomPayload(Facility $facility): array
{
    return [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
        'purpose' => 'Rapat koordinasi',
        'contact_phone' => '081377788899',
    ];
}

/**
 * @param  array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}  $set
 * @return array<string, mixed>
 */
function cooldownCanteenPayload(array $set): array
{
    return [
        'resource_type' => 'table_slot',
        'resource_id' => $set['table']->id,
        'time_slot_id' => $set['slot']->id,
        'service_date' => '2026-12-02',
        'participant_count' => 2,
        'purpose' => 'Diskusi kelompok',
        'contact_phone' => '081377788899',
    ];
}

test('a user below the no-show threshold can still book a room', function () {
    seedCooldownNoShow($this->user, $this->facility, '2026-11-20 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-11-25 10:00');

    $this->actingAs($this->user)
        ->postJson('/bookings', cooldownRoomPayload($this->facility))
        ->assertCreated();

    expect(Reservation::query()
        ->where('user_id', $this->user->id)
        ->where('status', 'pending')
        ->count())->toBe(1);
});

test('a user below the no-show threshold can still book a canteen table', function () {
    seedCooldownNoShow($this->user, $this->facility, '2026-11-20 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-11-25 10:00');

    $this->actingAs($this->user)
        ->postJson('/bookings', cooldownCanteenPayload(regressionCanteenSet()))
        ->assertCreated();
});

test('a user at the no-show threshold is rejected when booking a room', function () {
    seedRestrictedCooldown($this->user, $this->facility);

    $response = $this->actingAs($this->user)
        ->postJson('/bookings', cooldownRoomPayload($this->facility));

    $response->assertStatus(409)->assertJsonPath('code', 'availability');

    expect($response->json('message'))
        ->toContain('tidak hadir (no-show)')
        ->toContain('07 Dec 2026, 10:00 WIB')
        ->and(Reservation::query()
            ->where('user_id', $this->user->id)
            ->where('status', 'pending')
            ->count())->toBe(0);
});

test('a user at the no-show threshold is rejected when booking a canteen table', function () {
    seedRestrictedCooldown($this->user, $this->facility);

    $response = $this->actingAs($this->user)
        ->postJson('/bookings', cooldownCanteenPayload(regressionCanteenSet()));

    $response->assertStatus(409)->assertJsonPath('code', 'availability');

    expect($response->json('message'))
        ->toContain('07 Dec 2026, 10:00 WIB');
});

test('a user is free again after the cooldown period has passed', function () {
    seedCooldownNoShow($this->user, $this->facility, '2026-11-20 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-11-21 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-11-23 10:00');

    $this->actingAs($this->user)
        ->postJson('/bookings', cooldownRoomPayload($this->facility))
        ->assertCreated();
});

test('a user is free again after no-shows leave the window', function () {
    seedCooldownNoShow($this->user, $this->facility, '2026-10-20 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-10-22 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-10-25 10:00');

    $this->actingAs($this->user)
        ->postJson('/bookings', cooldownRoomPayload($this->facility))
        ->assertCreated();
});

test('admins are exempt from the no-show cooldown', function () {
    $admin = User::factory()->admin()->create();
    seedRestrictedCooldown($admin, $this->facility);

    expect(app(NoShowPolicyService::class)->evaluate($admin)['is_restricted'])->toBeFalse();

    $this->actingAs($admin)
        ->postJson('/bookings', cooldownRoomPayload($this->facility))
        ->assertCreated();
});

test('the dashboard exposes the restricted no-show status', function () {
    seedRestrictedCooldown($this->user, $this->facility);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('noShowStatus.is_restricted', true)
            ->where('noShowStatus.recent_no_show_count', 3)
            ->where('noShowStatus.threshold', 3)
            ->where('noShowStatus.window_days', 30)
            ->where('noShowStatus.restricted_until_local', '07 Dec 2026, 10:00 WIB')
            ->etc());
});

test('the booking wizard pages expose the no-show status', function () {
    seedRestrictedCooldown($this->user, $this->facility);

    $this->actingAs($this->user)
        ->get(route('bookings.create', ['resource_type' => 'interval']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateRoom')
            ->where('noShowStatus.is_restricted', true)
            ->etc());

    $this->actingAs($this->user)
        ->get(route('bookings.create', ['resource_type' => 'table_slot']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('noShowStatus.is_restricted', true)
            ->etc());
});

test('the manager queue shows the recent no-show count of the applicant', function () {
    seedCooldownNoShow($this->user, $this->facility, '2026-10-25 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-11-20 10:00');
    seedCooldownNoShow($this->user, $this->facility, '2026-11-25 10:00');

    Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $manager = User::factory()->manager()->create();
    $this->facility->managers()->attach($manager);

    $this->actingAs($manager)
        ->get(route('manager.reservations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->where('reservations.data.0.user.name', $this->user->name)
            ->where('reservations.data.0.user.recent_no_show_count', 2)
            ->etc());
});
