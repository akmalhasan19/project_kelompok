<?php

use App\Enums\ReservationStatus;
use App\Events\BlackoutImpactDetected;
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
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->otherFacility = makeAvailabilityFacility();
    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);
    $this->user = User::factory()->user()->create();
});

test('expire command expires overdue pending and draft reservations idempotently', function () {
    $overdue = Reservation::factory()->pending()->create([
        'facility_id' => $this->facility->id,
        'expires_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $stillValid = Reservation::factory()->pending()->create([
        'facility_id' => $this->facility->id,
        'expires_at' => Carbon\Carbon::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->artisan('reservations:expire')->assertSuccessful();

    expect($overdue->fresh()->status)->toBe(ReservationStatus::Expired)
        ->and($stillValid->fresh()->status)->toBe(ReservationStatus::Pending);

    $auditCountAfterFirstRun = AuditLog::query()->where('action', 'reservation.expired')->count();
    expect($auditCountAfterFirstRun)->toBe(1);

    // Running again is idempotent (no duplicate audit/history)
    $this->artisan('reservations:expire')->assertSuccessful();
    expect(AuditLog::query()->where('action', 'reservation.expired')->count())->toBe(1);
});

test('release no-show command marks overdue approved reservations, releases claims, and skips checked-in', function () {
    $canteen = Canteen::factory()->create(['no_show_grace_minutes' => 15]);
    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    $noShowReservation = Reservation::factory()->approved()->create([
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
    ]);

    SlotClaim::query()->create([
        'reservation_id' => $noShowReservation->id,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
    ]);

    // Already checked-in reservation must not be marked no_show (EC-14)
    $checkedInReservation = Reservation::factory()->checkedIn()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->artisan('reservations:release-no-show')->assertSuccessful();

    expect($noShowReservation->fresh()->status)->toBe(ReservationStatus::NoShow)
        ->and(SlotClaim::query()->count())->toBe(0)
        ->and($checkedInReservation->fresh()->status)->toBe(ReservationStatus::CheckedIn)
        ->and(AuditLog::query()->where('action', 'reservation.no_show')->count())->toBe(1);

    // Idempotent second run
    $this->artisan('reservations:release-no-show')->assertSuccessful();
    expect(AuditLog::query()->where('action', 'reservation.no_show')->count())->toBe(1);
});

test('complete command marks ended checked-in reservations as completed idempotently', function () {
    $ended = Reservation::factory()->checkedIn()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $ongoing = Reservation::factory()->checkedIn()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->artisan('reservations:complete')->assertSuccessful();

    expect($ended->fresh()->status)->toBe(ReservationStatus::Completed)
        ->and($ended->fresh()->completed_at)->not->toBeNull()
        ->and($ongoing->fresh()->status)->toBe(ReservationStatus::CheckedIn);

    // Idempotent second run
    $this->artisan('reservations:complete')->assertSuccessful();
    expect(AuditLog::query()->where('action', 'reservation.completed')->count())->toBe(1);
});

test('manager can create blackout on assigned facility and detects affected reservations (EC-09)', function () {
    Event::fake([BlackoutImpactDetected::class]);

    $existingApproved = Reservation::factory()->approved()->create([
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-03',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
    ]);

    // Unassigned facility is forbidden
    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), [
            'facility_id' => $this->otherFacility->id,
            'title' => 'Maintenance',
            'starts_at' => '2026-12-03 09:00',
            'ends_at' => '2026-12-03 12:00',
        ])
        ->assertForbidden();

    // Assigned facility succeeds, warns about affected reservation, and dispatches event
    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), [
            'facility_id' => $this->facility->id,
            'title' => 'Maintenance Proyektor',
            'starts_at' => '2026-12-03 09:00',
            'ends_at' => '2026-12-03 12:00',
            'reason' => 'Penggantian lampu proyektor.',
        ])
        ->assertRedirect()
        ->assertSessionHas('warning');

    expect($existingApproved->fresh()->status)->toBe(ReservationStatus::Approved);

    Event::assertDispatched(BlackoutImpactDetected::class, function (BlackoutImpactDetected $event) use ($existingApproved): bool {
        return $event->affectedReservations->contains('id', $existingApproved->id);
    });
});
