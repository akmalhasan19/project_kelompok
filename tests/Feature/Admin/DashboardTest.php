<?php

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('admin can view dashboard with empty dataset', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('days', 14)
            ->where('metrics.total', 0)
            ->where('metrics.approval_rate', 0)
            ->where('metrics.cancellation_rate', 0)
            ->where('metrics.no_show_rate', 0)
            ->has('dailyTrend', 14)
            ->has('facilityUtilization', 0)
            ->has('recentPending', 0)
            ->has('recentAuditLogs', 0)
        );
});

test('admin dashboard renders metrics, pending queue, and audit logs', function () {
    $admin = User::factory()->admin()->create();
    $facility = Facility::factory()->create(['name' => 'Aula Utama']);
    $today = CarbonImmutable::now('Asia/Jakarta')->setTime(10, 0);

    $pending = Reservation::factory()->pending()->create([
        'facility_id' => $facility->id,
        'service_date' => $today->toDateString(),
        'starts_at' => $today,
        'ends_at' => $today->addHour(),
    ]);

    Reservation::factory()->completed()->create([
        'facility_id' => $facility->id,
        'service_date' => $today->subDay()->toDateString(),
        'starts_at' => $today->subDay(),
        'ends_at' => $today->subDay()->addHour(),
    ]);

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'reservation.approved',
        'auditable_type' => Reservation::class,
        'auditable_id' => $pending->id,
        'old_values' => ['status' => 'pending'],
        'new_values' => ['status' => 'approved'],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.index', ['days' => 30]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('days', 30)
            ->where('metrics.total', 2)
            ->where('metrics.pending', 1)
            ->where('metrics.completed', 1)
            ->has('dailyTrend', 30)
            ->has('facilityUtilization', 1)
            ->has('recentPending', 1)
            ->has('recentAuditLogs', 1)
        );
});

test('regular users and managers are forbidden from admin dashboard', function () {
    $user = User::factory()->user()->create();
    $manager = User::factory()->manager()->create();

    $this->actingAs($user)->get(route('admin.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('admin.index'))->assertForbidden();
});
