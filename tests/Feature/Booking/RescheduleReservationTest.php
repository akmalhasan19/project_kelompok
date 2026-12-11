<?php

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\BlackoutDate;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->user()->create();
    $this->otherUser = User::factory()->user()->create();
    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);

    // Reservasi pending 2026-12-02 10:00–11:00 WIB milik $this->user.
    $this->pendingRoom = fn (array $overrides = []): Reservation => Reservation::factory()
        ->pending()
        ->create(array_merge([
            'user_id' => $this->user->id,
            'facility_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
            'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
            'participant_count' => 5,
            'purpose' => 'Rapat organisasi',
            'contact_name' => $this->user->name,
            'contact_phone' => '081234567890',
            'expires_at' => CarbonImmutable::parse('2026-12-02 07:00', 'Asia/Jakarta')->utc(),
        ], $overrides));

    $this->payload = [
        'service_date' => '2026-12-02',
        'starts_at' => '13:00',
        'ends_at' => '14:00',
        'participant_count' => 6,
        'purpose' => 'Rapat koordinasi',
        'contact_name' => $this->user->name,
        'contact_phone' => '0812000111222',
    ];
});

test('owner can reschedule a pending reservation keeping the code, resetting expiry, with one history and one audit', function () {
    $reservation = ($this->pendingRoom)();
    $code = $reservation->code;

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), $this->payload)
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Pending->value);

    $fresh = $reservation->fresh();

    expect($fresh->code)->toBe($code)
        ->and($fresh->status)->toBe(ReservationStatus::Pending)
        ->and($fresh->service_date->toDateString())->toBe('2026-12-02')
        ->and($fresh->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('13:00')
        ->and($fresh->ends_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('14:00')
        ->and($fresh->participant_count)->toBe(6)
        ->and($fresh->purpose)->toBe('Rapat koordinasi')
        ->and($fresh->expires_at->greaterThan(now()))->toBeTrue()
        ->and($fresh->expires_at->lessThanOrEqualTo(now()->addHours(24)->addMinute()))->toBeTrue();

    $history = ReservationStatusHistory::query()
        ->where('reservation_id', $reservation->id)
        ->where('from_status', ReservationStatus::Pending->value)
        ->where('to_status', ReservationStatus::Pending->value)
        ->first();

    /** @var array<string, mixed> $metadata */
    $metadata = $history->metadata ?? [];

    expect($history)->not->toBeNull()
        ->and($metadata['old']['starts_at'] ?? null)->not->toBeNull()
        ->and($metadata['new']['starts_at'] ?? null)->not->toBeNull()
        ->and(ReservationStatusHistory::query()->where('reservation_id', $reservation->id)->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.rescheduled')->count())->toBe(1);
});

test('reschedule overlapping its own old schedule succeeds but overlapping another booking returns 409', function () {
    $reservation = ($this->pendingRoom)();

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), [
            ...$this->payload,
            'starts_at' => '10:30',
            'ends_at' => '11:30',
        ])
        ->assertOk();

    expect($reservation->fresh()->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('10:30');

    $other = Reservation::factory()->pending()->create([
        'user_id' => $this->otherUser->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), $this->payload)
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    expect($reservation->fresh()->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('10:30')
        ->and(AuditLog::query()->where('action', 'reservation.rescheduled')->count())->toBe(1);
});

test('reschedule ignores itself for the weekly quota but fails when the quota is consumed by other bookings', function () {
    $reservation = ($this->pendingRoom)();

    // Dua booking lain pada minggu yang sama: kuota (3) tepat habis oleh
    // booking ini sendiri + dua booking lain.
    foreach (['2026-12-01 13:00', '2026-12-03 08:00'] as $start) {
        Reservation::factory()->approved()->create([
            'user_id' => $this->user->id,
            'facility_id' => $this->facility->id,
            'starts_at' => CarbonImmutable::parse($start, 'Asia/Jakarta')->utc(),
            'ends_at' => CarbonImmutable::parse($start, 'Asia/Jakarta')->addHour()->utc(),
        ]);
    }

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), $this->payload)
        ->assertOk();

    // Satu booking aktif lagi memenuhi kuota tanpa menghitung diri sendiri.
    Reservation::factory()->approved()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'starts_at' => CarbonImmutable::parse('2026-12-04 08:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-04 09:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), [...$this->payload, 'starts_at' => '15:00', 'ends_at' => '16:00'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');
});

test('reschedule is rejected for non-pending statuses with 409 and for non-owners with 403', function () {
    $approved = ($this->pendingRoom)(['status' => ReservationStatus::Approved, 'expires_at' => null]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $approved), $this->payload)
        ->assertStatus(409);

    $cancelled = ($this->pendingRoom)(['status' => ReservationStatus::Cancelled]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $cancelled), $this->payload)
        ->assertStatus(409);

    $checkedIn = ($this->pendingRoom)(['status' => ReservationStatus::CheckedIn]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $checkedIn), $this->payload)
        ->assertStatus(409);

    $reservation = ($this->pendingRoom)();

    $this->actingAs($this->otherUser)
        ->postJson(route('bookings.reschedule.store', $reservation), $this->payload)
        ->assertForbidden();

    $this->actingAs($this->manager)
        ->postJson(route('bookings.reschedule.store', $reservation), $this->payload)
        ->assertForbidden();

    expect(AuditLog::query()->where('action', 'reservation.rescheduled')->count())->toBe(0);
});

test('reschedule is rejected after the cutoff and after expiry with 409', function () {
    // Mulai lama 2026-12-01 10:00 WIB; cutoff 2 jam sebelumnya = 08:00 WIB,
    // tepat saat test berjalan (2026-12-01 08:00) sudah terlewati setelahnya.
    $cutoffPassed = ($this->pendingRoom)([
        'service_date' => '2026-12-01',
        'starts_at' => CarbonImmutable::parse('2026-12-01 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-01 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:01', 'Asia/Jakarta'));

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $cutoffPassed), $this->payload)
        ->assertStatus(409);

    $expired = ($this->pendingRoom)([
        'expires_at' => CarbonImmutable::parse('2026-12-01 07:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $expired), $this->payload)
        ->assertStatus(409);

    expect(AuditLog::query()->where('action', 'reservation.rescheduled')->count())->toBe(0);
});

test('reschedule is rejected outside operating hours, on blackout, and below minimum duration', function () {
    $reservation = ($this->pendingRoom)();

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), [...$this->payload, 'starts_at' => '21:00', 'ends_at' => '22:00'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'availability');

    BlackoutDate::factory()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), $this->payload)
        ->assertStatus(409);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $reservation), [...$this->payload, 'starts_at' => '15:00', 'ends_at' => '15:00'])
        ->assertStatus(409);

    expect($reservation->fresh()->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('10:00')
        ->and(AuditLog::query()->where('action', 'reservation.rescheduled')->count())->toBe(0);
});

test('approve winning first makes reschedule fail with 409 and exactly one audit, and reschedule winning first keeps approval working on the new schedule', function () {
    $approvedFirst = ($this->pendingRoom)();

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $approvedFirst))
        ->assertOk();

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $approvedFirst), $this->payload)
        ->assertStatus(409);

    expect($approvedFirst->fresh()->status)->toBe(ReservationStatus::Approved)
        ->and(AuditLog::query()->where('action', 'reservation.approved')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'reservation.rescheduled')->count())->toBe(0);

    $rescheduledFirst = ($this->pendingRoom)([
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->user)
        ->postJson(route('bookings.reschedule.store', $rescheduledFirst), [...$this->payload, 'starts_at' => '15:00', 'ends_at' => '16:00'])
        ->assertOk();

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $rescheduledFirst))
        ->assertOk();

    $fresh = $rescheduledFirst->fresh();

    expect($fresh->status)->toBe(ReservationStatus::Approved)
        ->and($fresh->starts_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('15:00')
        ->and(AuditLog::query()->where('action', 'reservation.approved')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'reservation.rescheduled')->count())->toBe(1);
});
