<?php

use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->assignedFacility = makeAvailabilityFacility(['name' => 'Ruang Gedung A']);
    $this->otherFacility = makeAvailabilityFacility(['name' => 'Ruang Gedung B']);

    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->assignedFacility->id);

    $this->admin = User::factory()->admin()->create();
    $this->user = User::factory()->user()->create();
});

test('a manager only sees reservations for assigned facilities in the queue', function () {
    $assignedReservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->assignedFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
    ]);

    Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->otherFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)
        ->get(route('manager.reservations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $assignedReservation->code)
            ->has('assignedFacilities', 1)
        );
});

test('a manager is forbidden from filtering or moderating an unassigned facility', function () {
    $otherReservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->otherFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)
        ->get(route('manager.reservations.index', ['facility_id' => $this->otherFacility->id]))
        ->assertForbidden();

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $otherReservation))
        ->assertForbidden();

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.reject', $otherReservation), [
            'reason' => 'Bukan fasilitas saya.',
        ])
        ->assertForbidden();
});

test('an admin sees all reservations across all facilities', function () {
    Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->assignedFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
    ]);

    Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->otherFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('manager.reservations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 2)
        );
});
