<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('check-in token generator returns a unique 64 character hex string', function () {
    $token = Reservation::generateCheckInToken();

    expect($token)->toMatch('/^[0-9a-f]{64}$/')
        ->and(Reservation::generateCheckInToken())->not->toBe($token);
});

test('check-in pin generator returns six characters without ambiguous characters', function () {
    for ($i = 0; $i < 50; $i++) {
        $pin = Reservation::generateCheckInPin();

        expect($pin)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/')
            ->and($pin)->not->toContain('0')
            ->and($pin)->not->toContain('O')
            ->and($pin)->not->toContain('1')
            ->and($pin)->not->toContain('I');
    }
});

test('canteen reservations automatically receive a token and pin on creation', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    $reservation = Reservation::factory()->approved()->create([
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
    ]);

    expect($reservation->check_in_token)->toMatch('/^[0-9a-f]{64}$/')
        ->and($reservation->check_in_pin)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/');
});

test('canteen reservations keep an explicitly provided token and pin', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    $reservation = Reservation::factory()->approved()->create([
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'check_in_token' => str_repeat('a', 64),
        'check_in_pin' => 'ABC234',
    ]);

    expect($reservation->check_in_token)->toBe(str_repeat('a', 64))
        ->and($reservation->check_in_pin)->toBe('ABC234');
});

test('room reservations do not require a check-in token or pin', function () {
    $reservation = Reservation::factory()->approved()->create();

    expect($reservation->canteen_table_id)->toBeNull()
        ->and($reservation->check_in_token)->toBeNull()
        ->and($reservation->check_in_pin)->toBeNull();
});

test('check-in tokens are unique', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);
    $attributes = [
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'check_in_token' => str_repeat('b', 64),
    ];

    Reservation::factory()->approved()->create($attributes);

    expect(fn () => Reservation::factory()->approved()->create($attributes))
        ->toThrow(QueryException::class);
});

test('the canteen factory state provides a valid token and pin', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    $reservation = Reservation::factory()->canteen()->approved()->create([
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
    ]);

    expect($reservation->facility_id)->toBeNull()
        ->and($reservation->check_in_token)->toMatch('/^[0-9a-f]{64}$/')
        ->and($reservation->check_in_pin)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/');
});

test('canteen staff assignment relations and isStaffedBy reflect the pivot table', function () {
    $canteen = Canteen::factory()->create();
    $staff = User::factory()->create();
    $other = User::factory()->create();

    $canteen->staff()->attach($staff);

    expect($canteen->isStaffedBy($staff))->toBeTrue()
        ->and($canteen->isStaffedBy($other))->toBeFalse()
        ->and($staff->assignedCanteens->contains($canteen))->toBeTrue()
        ->and($canteen->staff->contains($staff))->toBeTrue();

    $canteen->load('staff');

    expect($canteen->isStaffedBy($staff))->toBeTrue()
        ->and($canteen->isStaffedBy($other))->toBeFalse();
});

test('a user cannot be assigned to the same canteen twice', function () {
    $canteen = Canteen::factory()->create();
    $staff = User::factory()->create();

    $canteen->staff()->attach($staff);

    expect(fn () => $canteen->staff()->attach($staff))
        ->toThrow(QueryException::class);
});

test('checkedInBy relation resolves the verifying user', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);
    $verifier = User::factory()->create();

    $reservation = Reservation::factory()->approved()->create([
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
    ]);

    $reservation->update([
        'checked_in_by' => $verifier->id,
        'check_in_method' => 'qr_scan',
    ]);

    expect($reservation->refresh()->checkedInBy->is($verifier))->toBeTrue()
        ->and($reservation->check_in_method)->toBe('qr_scan');
});

test('the backfill command fills token and pin only for active canteen reservations', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);
    $canteenAttributes = [
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
    ];

    $approved = Reservation::factory()->approved()->create($canteenAttributes);
    $checkedIn = Reservation::factory()->checkedIn()->create($canteenAttributes);
    $pending = Reservation::factory()->pending()->create($canteenAttributes);
    $room = Reservation::factory()->approved()->create();

    foreach ([$approved, $checkedIn, $pending] as $reservation) {
        DB::table('reservations')->where('id', $reservation->id)->update([
            'check_in_token' => null,
            'check_in_pin' => null,
        ]);
    }

    $this->artisan('reservations:backfill-canteen-qr')->assertExitCode(0);

    expect($approved->refresh()->check_in_token)->toMatch('/^[0-9a-f]{64}$/')
        ->and($approved->check_in_pin)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/')
        ->and($checkedIn->refresh()->check_in_token)->toMatch('/^[0-9a-f]{64}$/')
        ->and($checkedIn->check_in_pin)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/')
        ->and($pending->refresh()->check_in_token)->toBeNull()
        ->and($pending->check_in_pin)->toBeNull()
        ->and($room->refresh()->check_in_token)->toBeNull()
        ->and($room->check_in_pin)->toBeNull();
});
