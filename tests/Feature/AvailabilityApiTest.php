<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));
});

test('the availability endpoint returns room slots with reasons', function () {
    $facility = makeAvailabilityFacility();

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => '2026-12-02',
        'participants' => 5,
    ]))
        ->assertOk()
        ->assertJsonPath('resource_type', 'interval')
        ->assertJsonPath('resource_id', $facility->id)
        ->assertJsonPath('service_date', '2026-12-02')
        ->assertJsonPath('timezone', 'Asia/Jakarta')
        ->assertJsonPath('requires_approval', true)
        ->assertJsonStructure([
            'resource_type',
            'resource_id',
            'service_date',
            'timezone',
            'requires_approval',
            'slots' => [['start', 'end', 'local_start', 'local_end', 'available', 'reason']],
        ]);
});

test('room availability marks slots unavailable below 20 percent of capacity', function () {
    // Facility berkapasitas 20 orang: minimal peserta adalah 4 orang (20%).
    $facility = makeAvailabilityFacility();

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => '2026-12-02',
        'participants' => 3,
    ]))
        ->assertOk()
        ->assertJsonPath('capacity', 20)
        ->assertJsonPath('min_participants', 4)
        ->assertJsonPath('slots.0.available', false)
        ->assertJsonPath(
            'slots.0.reason',
            'Jumlah peserta minimal 4 orang (20% dari kapasitas fasilitas 20 orang).',
        );
});

test('the availability endpoint returns canteen table slots without approval', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
        'no_show_grace_minutes' => 15,
    ]);
    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);

    TimeSlot::factory()->create([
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

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'table_slot',
        'resource_id' => $table->id,
        'date' => '2026-12-02',
        'participants' => 4,
    ]))
        ->assertOk()
        ->assertJsonPath('resource_type', 'table_slot')
        ->assertJsonPath('requires_approval', false)
        ->assertJsonPath('no_show_grace_minutes', 15)
        ->assertJsonCount(2, 'slots')
        ->assertJsonPath('slots.0.local_start', '11:00')
        ->assertJsonPath('slots.0.available', true);
});

test('canteen availability marks tables below the requested participant count as unavailable', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    CanteenTable::factory()->twoSeats()->create([
        'canteen_id' => $canteen->id,
        'code' => 'K-01',
    ]);
    CanteenTable::factory()->sixSeats()->create([
        'canteen_id' => $canteen->id,
        'code' => 'K-02',
    ]);
    TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
        'sort_order' => 1,
    ]);

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'canteen',
        'resource_id' => $canteen->id,
        'date' => '2026-12-02',
        'participants' => 6,
    ]))
        ->assertOk()
        ->assertJsonPath('participants', 6)
        ->assertJsonPath('slots.0.remaining_tables', 1)
        ->assertJsonPath('slots.0.tables.0.sufficient_seats', false)
        ->assertJsonPath('slots.0.tables.0.available', false)
        ->assertJsonPath('slots.0.tables.0.reason', 'Kursi tidak cukup (2 kursi).')
        ->assertJsonPath('slots.0.tables.1.sufficient_seats', true)
        ->assertJsonPath('slots.0.tables.1.available', true);
});

test('canteen availability returns the full range for a multi slot booking', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    TimeSlot::factory()->create([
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

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'canteen',
        'resource_id' => $canteen->id,
        'date' => '2026-12-02',
        'participants' => 4,
        'slot_count' => 2,
    ]))
        ->assertOk()
        ->assertJsonPath('slot_count', 2)
        ->assertJsonPath('slots.0.local_start', '11:00')
        ->assertJsonPath('slots.0.local_end', '12:00')
        ->assertJsonPath('slots.0.duration_minutes', 60)
        ->assertJsonPath('slots.0.available', true)
        ->assertJsonPath('slots.1.available', false);
});

test('slot_count above four is rejected by the availability endpoint', function () {
    $canteen = Canteen::factory()->create();

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'canteen',
        'resource_id' => $canteen->id,
        'date' => '2026-12-02',
        'slot_count' => 5,
    ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('slot_count');
});

test('a closed day returns an empty slot list', function () {
    $facility = makeAvailabilityFacility();

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => '2026-12-06',
    ]))
        ->assertOk()
        ->assertJsonPath('slots', []);
});

test('an invalid date returns a validation error', function () {
    $facility = makeAvailabilityFacility();

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => 'bukan-tanggal',
    ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('date');
});

test('an invalid resource type or id returns a validation error', function () {
    $this->getJson('/availability?resource_type=unknown&resource_id=1&date=2026-12-02')
        ->assertStatus(422)
        ->assertJsonValidationErrors('resource_type');

    $this->getJson('/availability?resource_type=interval&resource_id=0&date=2026-12-02')
        ->assertStatus(422)
        ->assertJsonValidationErrors('resource_id');
});

test('an unknown or archived resource returns 404', function () {
    $this->getJson('/availability?resource_type=interval&resource_id=9999&date=2026-12-02')
        ->assertNotFound();

    $archived = Facility::factory()->inactive()->create();

    $this->getJson('/availability?'.http_build_query([
        'resource_type' => 'interval',
        'resource_id' => $archived->id,
        'date' => '2026-12-02',
    ]))->assertNotFound();
});
