<?php

use App\Enums\ReservationStatus;
use App\Events\ReservationCancelled;
use App\Models\AuditLog;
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
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 07:00', 'Asia/Jakarta'));

    $this->user = User::factory()->user()->create();
    $this->facility = makeAvailabilityFacility();
});

test('a user can cancel their own pending or approved reservation before cutoff', function () {
    Event::fake([ReservationCancelled::class]);

    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->post(route('bookings.cancel', $reservation), [
            'reason' => 'Jadwal kegiatan digeser ke minggu depan.',
        ])
        ->assertRedirect(route('bookings.show', $reservation))
        ->assertSessionHas('success');

    $reservation->refresh();

    expect($reservation->status)->toBe(ReservationStatus::Cancelled)
        ->and($reservation->cancellation_reason)->toBe('Jadwal kegiatan digeser ke minggu depan.')
        ->and($reservation->cancelled_at)->not->toBeNull()
        ->and($reservation->histories()->where('to_status', ReservationStatus::Cancelled->value)->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.cancelled')->count())->toBe(1);

    Event::assertDispatched(ReservationCancelled::class, function (ReservationCancelled $event) use ($reservation): bool {
        return $event->reservation->is($reservation);
    });
});

test('cancelling a canteen reservation releases its active slot claim', function () {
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

    $reservation = Reservation::factory()->approved()->create([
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

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), [
            'reason' => 'Berubah rencana makan siang.',
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Cancelled->value);

    expect(SlotClaim::query()->count())->toBe(0);
});

test('a user cannot cancel a reservation after the two hour cutoff', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 08:30', 'Asia/Jakarta'));

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), [
            'reason' => 'Terlambat datang ke kampus.',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved);
});

test('a regular user is forbidden from cancelling a reservation after check-in', function () {
    $reservation = Reservation::factory()->checkedIn()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), [
            'reason' => 'Ingin membatalkan setelah check-in.',
        ])
        ->assertForbidden();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::CheckedIn);
});

test('an admin can force-cancel a checked-in reservation with reason and audit', function () {
    $admin = User::factory()->admin()->create();

    $reservation = Reservation::factory()->checkedIn()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($admin)
        ->postJson(route('bookings.cancel', $reservation), [
            'reason' => 'Kondisi darurat listrik gedung padam.',
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Cancelled->value);

    $audit = AuditLog::query()->where('action', 'reservation.cancelled')->latest('id')->first();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($audit?->new_values['force_cancel'] ?? false)->toBeTrue();
});

test('a user cannot view or cancel another users reservation', function () {
    $otherUser = User::factory()->user()->create();

    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $otherUser->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->get(route('bookings.show', $reservation))
        ->assertForbidden();

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), [
            'reason' => 'Bukan milik saya.',
        ])
        ->assertForbidden();
});

test('cancellation requires a reason of at least five characters', function () {
    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.cancel', $reservation), [
            'reason' => 'abc',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');
});
