<?php

use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('regular user receives accurate booking summary and null role summaries', function () {
    $user = User::factory()->user()->create();
    $facility = Facility::factory()->create();
    $start = CarbonImmutable::now('Asia/Jakarta')->addMinutes(10);

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => $start->toDateString(),
        'starts_at' => $start,
        'ends_at' => $start->addHour(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('bookingSummary.weekly_active_count', 1)
            ->where('bookingSummary.weekly_quota_limit', 3)
            ->where('bookingSummary.approved_count', 1)
            ->where('bookingSummary.pending_count', 0)
            ->where('bookingSummary.nearest_reservation.id', $reservation->id)
            ->where('bookingSummary.nearest_reservation.can_check_in', true)
            ->where('bookingSummary.nearest_reservation.can_complete', false)
            ->where('canteenSummary', null)
            ->where('managerSummary', null)
            ->where('adminSummary', null)
        );
});

test('canteen staff summary only counts bookings from assigned canteens', function () {
    $staff = User::factory()->canteenStaff()->create();
    $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();
    $start = CarbonImmutable::now('Asia/Jakarta')->setTime(12, 0);

    $assignedCanteen = Canteen::factory()->create();
    $otherCanteen = Canteen::factory()->create();
    $staff->assignedCanteens()->attach($assignedCanteen);

    $assignedTable = CanteenTable::factory()->create(['canteen_id' => $assignedCanteen->id]);
    $otherTable = CanteenTable::factory()->create(['canteen_id' => $otherCanteen->id]);
    $assignedSlot = TimeSlot::factory()->create(['canteen_id' => $assignedCanteen->id]);
    $otherSlot = TimeSlot::factory()->create(['canteen_id' => $otherCanteen->id]);

    Reservation::factory()->canteen()->approved()->create([
        'user_id' => User::factory()->user()->create()->id,
        'canteen_table_id' => $assignedTable->id,
        'time_slot_id' => $assignedSlot->id,
        'service_date' => $today,
        'starts_at' => $start,
        'ends_at' => $start->addMinutes(30),
    ]);

    Reservation::factory()->canteen()->approved()->create([
        'user_id' => User::factory()->user()->create()->id,
        'canteen_table_id' => $otherTable->id,
        'time_slot_id' => $otherSlot->id,
        'service_date' => $today,
        'starts_at' => $start,
        'ends_at' => $start->addMinutes(30),
    ]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('canteenSummary.assigned_canteens_count', 1)
            ->where('canteenSummary.approved_today', 1)
            ->where('canteenSummary.checked_in_today', 0)
            ->where('managerSummary', null)
            ->where('adminSummary', null)
        );
});

test('manager summary is scoped to assigned facilities', function () {
    $manager = User::factory()->manager()->create();
    $assignedFacility = Facility::factory()->create();
    $otherFacility = Facility::factory()->create();
    $manager->managedFacilities()->attach($assignedFacility);

    Reservation::factory()->pending()->create([
        'facility_id' => $assignedFacility->id,
        'user_id' => User::factory()->user()->create()->id,
    ]);

    Reservation::factory()->pending()->create([
        'facility_id' => $otherFacility->id,
        'user_id' => User::factory()->user()->create()->id,
    ]);

    $this->actingAs($manager)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('managerSummary.assigned_facilities_count', 1)
            ->where('managerSummary.pending_count', 1)
            ->where('canteenSummary', null)
            ->where('adminSummary', null)
        );
});

test('manager without facility assignment gets zero counts without error', function () {
    $manager = User::factory()->manager()->create();
    $facility = Facility::factory()->create();
    Reservation::factory()->pending()->create([
        'facility_id' => $facility->id,
        'user_id' => User::factory()->user()->create()->id,
    ]);

    $this->actingAs($manager)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('managerSummary.assigned_facilities_count', 0)
            ->where('managerSummary.pending_count', 0)
            ->where('managerSummary.approved_today', 0)
        );
});

test('admin receives every summary with accurate numbers', function () {
    $admin = User::factory()->admin()->create();
    $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();
    $start = CarbonImmutable::now('Asia/Jakarta')->setTime(13, 0);

    $facility = Facility::factory()->create();
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    $roomReservation = Reservation::factory()->pending()->create([
        'facility_id' => $facility->id,
        'user_id' => User::factory()->user()->create()->id,
        'service_date' => $today,
        'starts_at' => $start,
        'ends_at' => $start->addHour(),
    ]);

    Reservation::factory()->canteen()->approved()->create([
        'user_id' => User::factory()->user()->create()->id,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => $today,
        'starts_at' => $start,
        'ends_at' => $start->addMinutes(30),
    ]);

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'reservation.approved',
        'auditable_type' => Reservation::class,
        'auditable_id' => $roomReservation->id,
        'old_values' => ['status' => 'pending'],
        'new_values' => ['status' => 'approved'],
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('canteenSummary.assigned_canteens_count', 1)
            ->where('canteenSummary.approved_today', 1)
            ->where('managerSummary.assigned_facilities_count', 1)
            ->where('managerSummary.pending_count', 1)
            ->where('managerSummary.approved_today', 0)
            ->where('adminSummary.active_today', 2)
            ->where('adminSummary.audit_logs_today', 1)
            ->where('bookingSummary.weekly_active_count', 0)
        );
});
