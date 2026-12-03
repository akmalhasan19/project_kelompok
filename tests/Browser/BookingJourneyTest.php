<?php

use App\Enums\ReservationStatus;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->user = User::factory()->user()->create([
        'phone' => '081234567890',
    ]);
    $this->facility = makeAvailabilityFacility();
});

test('room booking journey: login, wizard, pending reservation, history, and cancel', function () {
    // 1. User opens facility detail and navigates to room booking wizard
    $this->actingAs($this->user)
        ->get(route('facilities.show', $this->facility))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Facilities/Show')
            ->where('facility.id', $this->facility->id)
        );

    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'interval',
            'facility_id' => $this->facility->id,
            'date' => '2026-12-02',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateRoom')
            ->where('selectedFacilityId', $this->facility->id)
            ->where('initialDate', '2026-12-02')
            ->has('initialAvailability.slots')
        );

    // 2. Submit room booking -> redirects to detail with pending status
    $storeResponse = $this->actingAs($this->user)
        ->post(route('bookings.store'), [
            'resource_type' => 'interval',
            'resource_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => '10:00',
            'ends_at' => '11:00',
            'participant_count' => 12,
            'purpose' => 'Praktikum Pemrograman Web',
            'contact_name' => $this->user->name,
            'contact_phone' => '081234567890',
        ]);

    $reservation = Reservation::query()->firstOrFail();

    $storeResponse
        ->assertRedirect(route('bookings.show', $reservation))
        ->assertSessionHas('success');

    expect($reservation->status)->toBe(ReservationStatus::Pending);

    // 3. Check reservation history lists only the user's reservation
    $this->actingAs($this->user)
        ->get(route('bookings.index', ['status' => 'pending']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Index')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $reservation->code)
            ->where('reservations.data.0.status', ReservationStatus::Pending->value)
        );

    // 4. Open reservation detail and verify can_cancel flag is true
    $this->actingAs($this->user)
        ->get(route('bookings.show', $reservation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Show')
            ->where('reservation.code', $reservation->code)
            ->where('permissions.can_cancel', true)
            ->has('histories', 1)
        );

    // 5. Cancel reservation with reason
    $this->actingAs($this->user)
        ->post(route('bookings.cancel', $reservation), [
            'reason' => 'Praktikum dipindah ke hari Kamis.',
        ])
        ->assertRedirect(route('bookings.show', $reservation))
        ->assertSessionHas('success');

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Cancelled);
});

test('canteen booking journey: catalog, availability, auto-approved reservation and claim', function () {
    $canteen = Canteen::factory()->create([
        'name' => 'Kantin Berkah',
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
        'no_show_grace_minutes' => 15,
    ]);
    $smallTable = CanteenTable::factory()->twoSeats()->create([
        'canteen_id' => $canteen->id,
        'code' => 'M-01',
    ]);
    $fourSeatTable = CanteenTable::factory()->fourSeats()->create([
        'canteen_id' => $canteen->id,
        'code' => 'M-02',
    ]);
    $slot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'label' => '11:00–11:30',
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
    ]);

    // 1. Open canteen booking page
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $canteen->id,
            'date' => '2026-12-02',
            'participants' => 4,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('selectedCanteenId', $canteen->id)
            ->where('initialAvailability.slots.0.remaining_tables', 1)
            ->where('initialAvailability.slots.0.tables.0.sufficient_seats', false)
            ->where('initialAvailability.slots.0.tables.1.sufficient_seats', true)
        );

    // 2. Verify canteen availability endpoint returns remaining tables and disables small table
    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'canteen',
        'resource_id' => $canteen->id,
        'date' => '2026-12-02',
        'participants' => 4,
    ]))
        ->assertOk()
        ->assertJsonPath('resource_type', 'canteen')
        ->assertJsonPath('slots.0.remaining_tables', 1)
        ->assertJsonPath('slots.0.tables.0.id', $smallTable->id)
        ->assertJsonPath('slots.0.tables.0.available', false)
        ->assertJsonPath('slots.0.tables.1.id', $fourSeatTable->id)
        ->assertJsonPath('slots.0.tables.1.available', true);

    // 3. Submit canteen booking -> auto-approved and claim created
    $storeResponse = $this->actingAs($this->user)
        ->post(route('bookings.store'), [
            'resource_type' => 'table_slot',
            'resource_id' => $fourSeatTable->id,
            'time_slot_id' => $slot->id,
            'service_date' => '2026-12-02',
            'participant_count' => 4,
            'purpose' => 'Makan siang bersama tim',
            'contact_phone' => '081234567890',
        ]);

    $reservation = Reservation::query()->firstOrFail();

    $storeResponse
        ->assertRedirect(route('bookings.show', $reservation))
        ->assertSessionHas('success');

    expect($reservation->status)->toBe(ReservationStatus::Approved)
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(1);

    // 4. Verify slot is now full for 4 participants
    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'canteen',
        'resource_id' => $canteen->id,
        'date' => '2026-12-02',
        'participants' => 4,
    ]))
        ->assertOk()
        ->assertJsonPath('slots.0.remaining_tables', 0)
        ->assertJsonPath('slots.0.available', false);
});

test('conflicting booking preserves user input and returns booking error', function () {
    Reservation::factory()->pending()->create([
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->from(route('bookings.create', ['resource_type' => 'interval', 'facility_id' => $this->facility->id]))
        ->actingAs($this->user)
        ->post(route('bookings.store'), [
            'resource_type' => 'interval',
            'resource_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => '10:30',
            'ends_at' => '11:30',
            'participant_count' => 10,
            'purpose' => 'Rapat evaluasi',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('booking')
        ->assertSessionHasInput('purpose', 'Rapat evaluasi');
});

test('canteen group booking journey reserves consecutive slots', function () {
    $canteen = Canteen::factory()->create([
        'name' => 'Kantin Puputan',
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    $table = CanteenTable::factory()->sixSeats()->create(['canteen_id' => $canteen->id]);
    $firstSlot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
        'sort_order' => 1,
    ]);
    TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'start_time' => '11:30:00',
        'end_time' => '12:00:00',
        'sort_order' => 2,
    ]);

    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $canteen->id,
            'date' => '2026-12-02',
            'participants' => 6,
            'slot_count' => 2,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('initialSlotCount', 2)
            ->where('initialAvailability.slot_count', 2)
            ->where('initialAvailability.slots.0.local_start', '11:00')
            ->where('initialAvailability.slots.0.local_end', '12:00')
        );

    $this->actingAs($this->user)
        ->post(route('bookings.store'), [
            'resource_type' => 'table_slot',
            'resource_id' => $table->id,
            'time_slot_id' => $firstSlot->id,
            'service_date' => '2026-12-02',
            'participant_count' => 6,
            'slot_count' => 2,
            'purpose' => 'Rapat kelompok',
            'contact_phone' => '081234567890',
        ])
        ->assertRedirect();

    $reservation = Reservation::query()->sole();

    expect($reservation->slot_count)->toBe(2)
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(2)
        ->and($reservation->ends_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('12:00');
});
