<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->user = User::factory()->user()->create();

    $this->canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
        'is_active' => true,
    ]);
    $this->otherCanteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
        'is_active' => true,
    ]);

    $this->tableA = CanteenTable::factory()->fourSeats()->create([
        'canteen_id' => $this->canteen->id,
        'code' => 'A01',
    ]);
    $this->tableB = CanteenTable::factory()->fourSeats()->create([
        'canteen_id' => $this->canteen->id,
        'code' => 'A02',
    ]);
    $this->otherTable = CanteenTable::factory()->fourSeats()->create([
        'canteen_id' => $this->otherCanteen->id,
        'code' => 'B01',
    ]);

    $this->slot1 = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'label' => '10:00-10:30',
        'start_time' => '10:00:00',
        'end_time' => '10:30:00',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $this->slot2 = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'label' => '11:00-11:30',
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
        'sort_order' => 2,
        'is_active' => true,
    ]);
    $this->otherSlot = TimeSlot::factory()->create([
        'canteen_id' => $this->otherCanteen->id,
        'label' => '10:00-10:30',
        'start_time' => '10:00:00',
        'end_time' => '10:30:00',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    Reservation::factory()->canteen()->approved()->create([
        'user_id' => $this->user->id,
        'canteen_table_id' => $this->tableA->id,
        'time_slot_id' => $this->slot1->id,
        'service_date' => '2026-12-01',
        'starts_at' => Carbon\Carbon::parse('2026-12-01 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-01 10:30', 'Asia/Jakarta')->utc(),
        'participant_count' => 2,
    ]);
});

test('canteen detail returns live initial availability with the booked table taken today', function () {
    $this->get(route('canteens.show', $this->canteen))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Canteens/Show')
            ->where('initialDate', '2026-12-01')
            ->where('initialParticipants', 2)
            ->where('initialAvailability.resource_type', 'canteen')
            ->where('initialAvailability.resource_id', $this->canteen->id)
            ->where('initialAvailability.service_date', '2026-12-01')
            ->where('initialAvailability.participants', 2)
            ->has('initialAvailability.slots', 2)
            ->where('initialAvailability.slots.0.time_slot_id', $this->slot1->id)
            ->where('initialAvailability.slots.0.remaining_tables', 1)
            ->where('initialAvailability.slots.0.total_tables', 2)
            ->where('initialAvailability.slots.0.tables.0.code', 'A01')
            ->where('initialAvailability.slots.0.tables.0.available', false)
            ->where('initialAvailability.slots.0.tables.1.code', 'A02')
            ->where('initialAvailability.slots.0.tables.1.available', true)
        );
});

test('canteen booking wizard prefills a valid time slot and table from query parameters', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $this->canteen->id,
            'date' => '2026-12-02',
            'participants' => 2,
            'time_slot_id' => $this->slot1->id,
            'table_id' => $this->tableA->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('selectedCanteenId', $this->canteen->id)
            ->where('initialDate', '2026-12-02')
            ->where('initialTimeSlotId', $this->slot1->id)
            ->where('initialTableId', $this->tableA->id)
        );
});

test('canteen booking wizard falls back to null when the requested table is already booked', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $this->canteen->id,
            'date' => '2026-12-01',
            'participants' => 2,
            'time_slot_id' => $this->slot1->id,
            'table_id' => $this->tableA->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('initialTimeSlotId', null)
            ->where('initialTableId', null)
        );
});

test('canteen booking wizard falls back to null when the requested slot is fully booked', function () {
    foreach ([$this->tableA, $this->tableB] as $table) {
        Reservation::factory()->canteen()->approved()->create([
            'user_id' => $this->user->id,
            'canteen_table_id' => $table->id,
            'time_slot_id' => $this->slot2->id,
            'service_date' => '2026-12-01',
            'starts_at' => Carbon\Carbon::parse('2026-12-01 11:00', 'Asia/Jakarta')->utc(),
            'ends_at' => Carbon\Carbon::parse('2026-12-01 11:30', 'Asia/Jakarta')->utc(),
            'participant_count' => 2,
        ]);
    }

    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $this->canteen->id,
            'date' => '2026-12-01',
            'participants' => 2,
            'time_slot_id' => $this->slot2->id,
            'table_id' => $this->tableA->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('initialTimeSlotId', null)
            ->where('initialTableId', null)
        );
});

test('canteen booking wizard falls back to null for a slot from another canteen', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $this->canteen->id,
            'date' => '2026-12-02',
            'participants' => 2,
            'time_slot_id' => $this->otherSlot->id,
            'table_id' => $this->otherTable->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('initialTimeSlotId', null)
            ->where('initialTableId', null)
        );
});

test('canteen booking wizard falls back to null for a table from another canteen', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $this->canteen->id,
            'date' => '2026-12-02',
            'participants' => 2,
            'time_slot_id' => $this->slot1->id,
            'table_id' => $this->otherTable->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('initialTimeSlotId', null)
            ->where('initialTableId', null)
        );
});

test('canteen booking wizard keeps null prefill without time slot and table parameters', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'table_slot',
            'canteen_id' => $this->canteen->id,
            'date' => '2026-12-02',
            'participants' => 2,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateCanteen')
            ->where('initialTimeSlotId', null)
            ->where('initialTableId', null)
        );
});
