<?php

use App\Models\AuditLog;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AuditLogService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Buat satu baris audit log untuk pengujian filter.
 *
 * @param  array<string, mixed>  $values
 */
function auditLogExplorerRow(array $values = []): AuditLog
{
    $log = AuditLog::create(array_merge([
        'user_id' => null,
        'action' => 'reservation.approved',
        'auditable_type' => Reservation::class,
        'auditable_id' => 1,
        'old_values' => ['status' => 'pending'],
        'new_values' => ['status' => 'approved'],
        'ip_address' => '10.0.0.1',
        'user_agent' => 'Pest',
    ], $values));

    if (array_key_exists('created_at', $values)) {
        $log->forceFill(['created_at' => $values['created_at']])->save();
    }

    return $log->refresh();
}

/**
 * Pastikan hasil halaman tepat berisi id audit log yang diharapkan.
 *
 * @param  array<int, int>  $expectedIds
 */
function assertAuditLogIds(TestResponse $response, array $expectedIds): void
{
    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', count($expectedIds))
            ->where(
                'logs.data',
                fn ($rows) => collect($rows)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all() === $expectedIds,
            )
        );
}

test('guests are redirected and non-admin roles are forbidden', function () {
    $this->get(route('admin.audit-logs.index'))->assertRedirect(route('login'));

    foreach (['user', 'manager', 'canteenStaff'] as $state) {
        $actor = User::factory()->{$state}()->create();

        $this->actingAs($actor)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }
});

test('admin sees audit rows with old and new values', function () {
    $admin = User::factory()->admin()->create();
    $log = auditLogExplorerRow(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/AuditLogs/Index')
            ->has('logs.data', 1)
            ->where('logs.data.0.id', $log->id)
            ->where('logs.data.0.action', 'reservation.approved')
            ->where('logs.data.0.actor.email', $admin->email)
            ->where('logs.data.0.auditable_type', 'Reservation')
            ->where('logs.data.0.auditable_id', 1)
            ->where('logs.data.0.auditable_url', route('bookings.show', 1))
            ->where('logs.data.0.old_values.status', 'pending')
            ->where('logs.data.0.new_values.status', 'approved')
            ->where('logs.data.0.ip_address', '10.0.0.1')
            ->where('logs.data.0.user_agent', 'Pest')
            ->has('actionOptions', 1)
            ->has('auditableTypeOptions', 5)
        );
});

test('action and auditable type filters return the matching subset', function () {
    $admin = User::factory()->admin()->create();

    $reservationLog = auditLogExplorerRow([
        'action' => 'reservation.approved',
        'auditable_type' => Reservation::class,
    ]);
    $userLog = auditLogExplorerRow([
        'action' => 'user.role_updated',
        'auditable_type' => User::class,
    ]);

    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['action' => 'user.role_updated'])), [$userLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['action' => 'reservation.approved'])), [$reservationLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['auditable_type' => 'User'])), [$userLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['auditable_type' => 'Reservation'])), [$reservationLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['auditable_type' => 'Facility'])), []);
});

test('actor filter separates system rows from named and email actors', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->user()->create([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.test',
    ]);

    $systemLog = auditLogExplorerRow(['user_id' => null]);
    $namedLog = auditLogExplorerRow(['user_id' => $other->id]);
    auditLogExplorerRow(['user_id' => $admin->id]);

    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['actor' => 'system'])), [$systemLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['actor' => 'Budi'])), [$namedLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['actor' => 'budi@example.test'])), [$namedLog->id]);
});

test('date filters use WIB day boundaries', function () {
    $admin = User::factory()->admin()->create();

    $beforeMidnightLocal = auditLogExplorerRow(['created_at' => '2026-12-10 23:30:00']);
    $afterMidnightLocal = auditLogExplorerRow(['created_at' => '2026-12-11 00:30:00']);
    $endOfDayLocal = auditLogExplorerRow(['created_at' => '2026-12-11 23:59:59']);

    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['from' => '2026-12-11'])), [$endOfDayLocal->id, $afterMidnightLocal->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['to' => '2026-12-10'])), [$beforeMidnightLocal->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['from' => '2026-12-11', 'to' => '2026-12-11'])), [$endOfDayLocal->id, $afterMidnightLocal->id]);
});

test('keyword filter matches numeric id ip address and action', function () {
    $admin = User::factory()->admin()->create();

    $reservationLog = auditLogExplorerRow([
        'auditable_id' => 4321,
        'ip_address' => '10.1.1.1',
        'action' => 'reservation.approved',
    ]);
    $ipLog = auditLogExplorerRow([
        'auditable_id' => 9,
        'ip_address' => '203.0.113.77',
        'action' => 'reservation.rejected',
    ]);

    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['q' => '4321'])), [$reservationLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['q' => '203.0.113'])), [$ipLog->id]);
    assertAuditLogIds($this->actingAs($admin)->get(route('admin.audit-logs.index', ['q' => 'rejected'])), [$ipLog->id]);
});

test('invalid filters return 422', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->getJson(route('admin.audit-logs.index', [
            'from' => '2026-12-11',
            'to' => '2026-12-10',
        ]))
        ->assertStatus(422);

    $this->actingAs($admin)
        ->getJson(route('admin.audit-logs.index', [
            'auditable_type' => 'UnknownModel',
        ]))
        ->assertStatus(422);
});

test('sanitized sensitive fields never leak into the response', function () {
    $admin = User::factory()->admin()->create();
    $subject = User::factory()->user()->create();

    app(AuditLogService::class)->record(
        action: 'user.updated',
        subject: $subject,
        actor: $admin,
        oldValues: ['name' => 'Lama', 'password' => 'rahasia-explorer'],
        newValues: ['name' => 'Baru', 'api_key' => 'kunci-explorer'],
    );

    $response = $this->actingAs($admin)->get(route('admin.audit-logs.index'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.old_values', ['name' => 'Lama'])
            ->where('logs.data.0.new_values', ['name' => 'Baru'])
        );

    $response
        ->assertDontSee('rahasia-explorer')
        ->assertDontSee('kunci-explorer');
});
