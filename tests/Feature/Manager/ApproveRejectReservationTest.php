<?php

use App\Enums\ReservationStatus;
use App\Events\ReservationApproved;
use App\Events\ReservationRejected;
use App\Models\AuditLog;
use App\Models\BlackoutDate;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility(['capacity' => 20]);
    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);
    $this->user = User::factory()->user()->create();
});

test('a manager approves a valid pending reservation with audit and event', function () {
    Event::fake([ReservationApproved::class]);

    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 15,
    ]);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation), [
            'notes' => 'Silakan ambil kunci di pos Gedung A.',
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Approved->value);

    $reservation->refresh();

    expect($reservation->status)->toBe(ReservationStatus::Approved)
        ->and($reservation->approved_by)->toBe($this->manager->id)
        ->and($reservation->approved_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'reservation.approved')->count())->toBe(1);

    Event::assertDispatched(ReservationApproved::class, fn (ReservationApproved $e): bool => $e->reservation->is($reservation));
});

test('approval revalidates and returns 409 when a new blackout overlaps the reservation', function () {
    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 10,
    ]);

    BlackoutDate::factory()->create([
        'facility_id' => $this->facility->id,
        'title' => 'Perbaikan Listrik',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 09:30', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation))
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending);
});

test('approval revalidates the 20 percent minimum when capacity grows after submission', function () {
    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 10,
    ]);

    // Kapasitas dinaikkan setelah booking diajukan: minimal kini 20 orang (20% dari 100).
    $this->facility->update(['capacity' => 100]);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation))
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending);
});

test('approval revalidates and returns 409 when capacity is exceeded or another slot conflicts', function () {
    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 18,
    ]);

    // Capacity lowered after booking was submitted
    $this->facility->update(['capacity' => 10]);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation))
        ->assertStatus(409);

    // Restore capacity, but add an overlapping approved reservation
    $this->facility->update(['capacity' => 20]);

    Reservation::factory()->approved()->create([
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $reservation))
        ->assertStatus(409);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending);
});

test('reject requires a reason, releases any slot claim, and records audit', function () {
    Event::fake([ReservationRejected::class]);

    $admin = User::factory()->admin()->create();
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    SlotClaim::query()->create([
        'reservation_id' => $reservation->id,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
    ]);

    // Empty reason is rejected with 422
    $this->actingAs($admin)
        ->postJson(route('manager.reservations.reject', $reservation), ['reason' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    // Valid reason rejects and releases claim
    $this->actingAs($admin)
        ->postJson(route('manager.reservations.reject', $reservation), [
            'reason' => 'Kantin sedang ditutup untuk inspeksi kebersihan.',
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Rejected->value);

    expect($reservation->fresh()->rejection_reason)->toBe('Kantin sedang ditutup untuk inspeksi kebersihan.')
        ->and(SlotClaim::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'reservation.rejected')->count())->toBe(1);

    Event::assertDispatched(ReservationRejected::class);
});
