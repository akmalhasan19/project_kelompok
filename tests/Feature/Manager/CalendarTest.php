<?php

use App\Models\BlackoutDate;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $this->assignedFacility = makeAvailabilityFacility(['name' => 'Lab Jaringan']);
    $this->otherFacility = makeAvailabilityFacility(['name' => 'Aula Utama']);

    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->assignedFacility->id);
    $this->admin = User::factory()->admin()->create();
});

test('manager calendar returns weekly reservations and blackouts for assigned facility only', function () {
    Reservation::factory()->pending()->create([
        'facility_id' => $this->assignedFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    BlackoutDate::factory()->create([
        'facility_id' => $this->assignedFacility->id,
        'title' => 'Perawatan AC',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 15:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)
        ->get(route('manager.calendar', ['facility' => $this->assignedFacility->id, 'week' => '2026-12-02']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/Calendar')
            ->where('selectedFacility.id', $this->assignedFacility->id)
            ->has('days', 7)
            ->has('reservations', 1)
            ->has('blackouts', 1)
        );

    // Unassigned facility calendar is forbidden
    $this->actingAs($this->manager)
        ->get(route('manager.calendar', $this->otherFacility))
        ->assertForbidden();
});

test('manager dashboard returns operational daily metrics scoped to assigned facilities', function () {
    Reservation::factory()->pending()->create([
        'facility_id' => $this->assignedFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    Reservation::factory()->approved()->create([
        'facility_id' => $this->assignedFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    // Unassigned facility reservation should not be counted for manager
    Reservation::factory()->pending()->create([
        'facility_id' => $this->otherFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)
        ->get(route('manager.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/Dashboard')
            ->where('metrics.pending', 1)
            ->where('metrics.approved_today', 1)
            ->where('metrics.assigned_facilities', 1)
        );
});
