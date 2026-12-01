<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Availability\AvailabilityService;
use App\Services\Availability\Strategies\TableSlotBookingStrategy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
        'no_show_grace_minutes' => 15,
    ]);

    $this->table = CanteenTable::factory()->create([
        'canteen_id' => $this->canteen->id,
        'seat_count' => 4,
    ]);

    $this->slot = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
        'sort_order' => 1,
    ]);
});

test('a free table slot is available', function () {
    $strategy = app(TableSlotBookingStrategy::class);
    $context = availabilityContextForTable($this->table, $this->slot, '2026-12-02', 4);

    expect($strategy->isAvailable($context))->toBeTrue()
        ->and($strategy->explainUnavailable($context))->toBeNull();
});

test('participants may not exceed the table seat count', function () {
    $strategy = app(TableSlotBookingStrategy::class);
    $context = availabilityContextForTable($this->table, $this->slot, '2026-12-02', 5);

    expect($strategy->isAvailable($context))->toBeFalse()
        ->and($strategy->explainUnavailable($context))->toContain('kapasitas meja (4 kursi)');
});

test('an inactive table or canteen is rejected', function () {
    $strategy = app(TableSlotBookingStrategy::class);

    $this->table->update(['is_active' => false]);
    $inactiveTable = availabilityContextForTable($this->table->refresh(), $this->slot, '2026-12-02', 2);

    expect($strategy->isAvailable($inactiveTable))->toBeFalse()
        ->and($strategy->explainUnavailable($inactiveTable))->toContain('Meja tidak aktif');

    $this->table->update(['is_active' => true]);
    $this->canteen->update(['is_active' => false]);
    $inactiveCanteen = availabilityContextForTable($this->table->refresh(), $this->slot, '2026-12-02', 2);

    expect($strategy->isAvailable($inactiveCanteen))->toBeFalse()
        ->and($strategy->explainUnavailable($inactiveCanteen))->toContain('Kantin tidak aktif');
});

test('an inactive slot or a slot from another canteen is rejected', function () {
    $strategy = app(TableSlotBookingStrategy::class);

    $this->slot->update(['is_active' => false]);
    $inactive = availabilityContextForTable($this->table, $this->slot->refresh(), '2026-12-02', 2);

    expect($strategy->isAvailable($inactive))->toBeFalse()
        ->and($strategy->explainUnavailable($inactive))->toContain('Slot waktu tidak tersedia');

    $otherCanteen = Canteen::factory()->create();
    $foreignSlot = TimeSlot::factory()->create([
        'canteen_id' => $otherCanteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
    ]);
    $foreign = availabilityContextForTable($this->table, $foreignSlot, '2026-12-02', 2);

    expect($strategy->isAvailable($foreign))->toBeFalse();
});

test('a slot outside the canteen operating hours is rejected', function () {
    $earlySlot = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '08:00:00',
        'end_time' => '08:30:00',
    ]);

    $strategy = app(TableSlotBookingStrategy::class);
    $context = availabilityContextForTable($this->table, $earlySlot, '2026-12-02', 2);

    expect($strategy->isAvailable($context))->toBeFalse()
        ->and($strategy->explainUnavailable($context))->toContain('jam operasional kantin');
});

test('a claimed slot or holding reservation makes the table unavailable', function () {
    ensureAvailabilityReservationTables();

    $claimedReservation = seedAvailabilityReservation([
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02',
        'status' => 'pending',
    ]);

    DB::table('slot_claims')->insert([
        'reservation_id' => $claimedReservation,
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02',
        'released_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $strategy = app(TableSlotBookingStrategy::class);
    $claimed = availabilityContextForTable($this->table, $this->slot, '2026-12-02', 2);

    expect($strategy->isAvailable($claimed))->toBeFalse()
        ->and($strategy->explainUnavailable($claimed))->toContain('sudah dipesan');

    DB::table('slot_claims')->where('canteen_table_id', $this->table->id)->update(['released_at' => now()]);
    DB::table('reservations')->where('id', $claimedReservation)->update(['status' => 'cancelled']);

    $released = availabilityContextForTable($this->table, $this->slot, '2026-12-02', 2);
    expect($strategy->isAvailable($released))->toBeTrue();

    seedAvailabilityReservation([
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02',
        'status' => 'approved',
    ]);

    $reserved = availabilityContextForTable($this->table, $this->slot, '2026-12-02', 2);
    expect($strategy->isAvailable($reserved))->toBeFalse();
});

test('canteen availability applies auto approve and no show grace rules', function () {
    $this->slot->update(['is_active' => false]);
    TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '12:00:00',
        'end_time' => '12:30:00',
        'sort_order' => 2,
    ]);

    $payload = app(AvailabilityService::class)->forCanteenTable(
        $this->table->refresh(),
        '2026-12-02',
        2,
        User::factory()->create(),
    );

    expect($payload['requires_approval'])->toBeFalse()
        ->and($payload['no_show_grace_minutes'])->toBe(15)
        ->and($payload['timezone'])->toBe('Asia/Jakarta')
        ->and($payload['slots'])->toHaveCount(1)
        ->and($payload['slots'][0]['local_start'])->toBe('12:00')
        ->and($payload['slots'][0]['available'])->toBeTrue();
});
