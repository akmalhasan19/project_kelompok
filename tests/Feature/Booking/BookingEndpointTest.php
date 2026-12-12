<?php

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->create();
});

test('a guest cannot create a reservation', function () {
    $this->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
    ])->assertUnauthorized();

    expect(Reservation::query()->count())->toBe(0);
});

test('an authenticated user creates a pending room reservation', function () {
    $response = $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
        'purpose' => 'Rapat organisasi',
        'contact_phone' => '081234567890',
    ]);

    $response->assertCreated()
        ->assertJsonPath('reservation.status', ReservationStatus::Pending->value)
        ->assertJsonPath('reservation.requires_approval', true)
        ->assertJsonStructure(['reservation' => ['id', 'code', 'status', 'starts_at', 'ends_at']]);

    expect(Reservation::query()->count())->toBe(1)
        ->and(Reservation::query()->first()->histories()->count())->toBe(1)
        ->and(AuditLog::query()->count())->toBe(1);
});

test('the documented iso payload from the data contract is accepted', function () {
    $response = $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '2026-12-02T10:00:00+07:00',
        'ends_at' => '2026-12-02T11:00:00+07:00',
        'participant_count' => 18,
        'purpose' => 'Kuliah pemrograman web',
        'contact_phone' => '081234567890',
    ]);

    $response->assertCreated();

    $reservation = Reservation::query()->firstOrFail();

    expect($reservation->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('10:00')
        ->and($reservation->ends_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('11:00')
        ->and($reservation->participant_count)->toBe(18);
});

test('an overlapping booking is answered with a safe conflict response', function () {
    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
    ])->assertCreated();

    $response = $this->actingAs(User::factory()->create())->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:30',
        'ends_at' => '11:30',
        'participant_count' => 10,
    ]);

    $response->assertStatus(409)
        ->assertJsonStructure(['message', 'code']);

    $body = $response->json();

    expect($body['code'])->toBe('availability')
        ->and($body['message'])->not->toContain('select')
        ->and($body['message'])->not->toContain('sqlite')
        ->and($body['message'])->not->toContain('SQLSTATE')
        ->and(Reservation::query()->count())->toBe(1);
});

test('a room booking below 20 percent of capacity is refused and creates no reservation', function () {
    // Facility berkapasitas 20 orang: minimal peserta adalah 4 orang (20%).
    $response = $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 3,
    ]);

    $response->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($response->json('message'))
        ->toContain('Jumlah peserta minimal 4 orang (20% dari kapasitas fasilitas 20 orang).')
        ->and(Reservation::query()->count())->toBe(0);
});

test('a room booking exactly at 20 percent of capacity is accepted', function () {
    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 4,
    ])->assertCreated();

    expect(Reservation::query()->count())->toBe(1)
        ->and(Reservation::query()->first()->participant_count)->toBe(4);
});

test('invalid input is rejected with field level validation errors', function () {
    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => 'bukan waktu',
        'ends_at' => '11:00',
        'participant_count' => 0,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['starts_at', 'participant_count']);

    expect(Reservation::query()->count())->toBe(0);
});

test('a canteen booking is auto approved and stores its claim', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
    ]);

    $response = $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'table_slot',
        'resource_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
        'participant_count' => 4,
        'purpose' => 'Makan siang',
        'contact_phone' => '081234567890',
    ]);

    $response->assertCreated()
        ->assertJsonPath('reservation.status', ReservationStatus::Approved->value)
        ->assertJsonPath('reservation.requires_approval', false);

    expect(SlotClaim::query()->count())->toBe(1)
        ->and(Reservation::query()->first()->canteen_table_id)->toBe($table->id);
});

test('a canteen booking can span two consecutive slots', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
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

    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'table_slot',
        'resource_id' => $table->id,
        'time_slot_id' => TimeSlot::query()->where('canteen_id', $canteen->id)->min('id'),
        'service_date' => '2026-12-02',
        'participant_count' => 4,
        'slot_count' => 2,
        'contact_phone' => '081234567890',
    ])->assertCreated()->assertJsonPath('reservation.slot_count', 2);

    $reservation = Reservation::query()->sole();

    expect($reservation->slot_count)->toBe(2)
        ->and($reservation->ends_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('12:00')
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(2);
});

test('slot_count greater than four is rejected', function () {
    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'table_slot',
        'resource_id' => 1,
        'time_slot_id' => 1,
        'service_date' => '2026-12-02',
        'participant_count' => 4,
        'slot_count' => 5,
    ])->assertStatus(422)->assertJsonValidationErrors('slot_count');
});

test('a table booking with more participants than seats is rejected', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    $table = CanteenTable::factory()->twoSeats()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
    ]);

    $this->from('/bookings/create?canteen_id='.$canteen->id)
        ->actingAs($this->user)
        ->post('/bookings', [
            'resource_type' => 'table_slot',
            'resource_id' => $table->id,
            'time_slot_id' => $slot->id,
            'service_date' => '2026-12-02',
            'participant_count' => 6,
            'purpose' => 'Rapat kelompok',
            'contact_phone' => '081234567890',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors([
            'booking' => 'Jumlah peserta melebihi kapasitas meja (2 kursi).',
        ]);

    expect(Reservation::query()->count())->toBe(0);
});

test('the booking action does not produce n plus one queries', function () {
    DB::enableQueryLog();

    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
    ])->assertCreated();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $reservationQueries = collect($queries)
        ->filter(fn (array $query): bool => str_contains($query['query'], 'from "reservations"'))
        ->count();

    // 3 query reservasi lama + 1 agregasi cooldown no-show (Fase 3).
    expect($reservationQueries)->toBeLessThanOrEqual(4)
        ->and(count($queries))->toBeLessThanOrEqual(40);
});

test('a conflicting booking from a web form redirects back with an error', function () {
    $this->actingAs($this->user)->postJson('/bookings', [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
    ])->assertCreated();

    $this->from('/facilities/'.$this->facility->id)
        ->actingAs(User::factory()->create())
        ->post('/bookings', [
            'resource_type' => 'interval',
            'resource_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => '10:30',
            'ends_at' => '11:30',
            'participant_count' => 10,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('booking');

    expect(Reservation::query()->count())->toBe(1);
});
