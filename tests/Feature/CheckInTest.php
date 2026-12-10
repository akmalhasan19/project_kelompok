<?php

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->user()->create();
    $this->otherUser = User::factory()->user()->create();
});

test('check-in succeeds within window and rejects duplicate check-in with 409', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:40', 'Asia/Jakarta'));

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    // First check-in succeeds (20 minutes before start, inside 30-min early window)
    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);

    $reservation->refresh();

    expect($reservation->status)->toBe(ReservationStatus::CheckedIn)
        ->and($reservation->checked_in_at)->not->toBeNull()
        ->and($reservation->checked_in_by)->toBe($this->user->id)
        ->and($reservation->check_in_method)->toBe('self')
        ->and(AuditLog::query()->where('action', 'reservation.checked_in')->count())->toBe(1);

    // Second check-in returns 409 without duplicate audit (EC-13)
    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertStatus(409);

    expect(AuditLog::query()->where('action', 'reservation.checked_in')->count())->toBe(1);
});

test('check-in outside the allowed window is rejected with 409', function () {
    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    // Too early (45 minutes before start)
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:15', 'Asia/Jakarta'));
    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertStatus(409);

    // Too late (20 minutes after start, past 15-min grace)
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 10:20', 'Asia/Jakarta'));
    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertStatus(409);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved);
});

test('another regular user cannot check in someone elses reservation', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->otherUser)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertForbidden();
});
