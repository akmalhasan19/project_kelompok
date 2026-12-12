<?php

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\NoShowPolicyService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->target = User::factory()->create();
    $this->facility = makeAvailabilityFacility();

    foreach (['2026-11-20 10:00', '2026-11-25 10:00', '2026-11-30 10:00'] as $startsAtLocal) {
        $start = CarbonImmutable::parse($startsAtLocal, 'Asia/Jakarta');

        Reservation::factory()->noShow()->create([
            'user_id' => $this->target->id,
            'facility_id' => $this->facility->id,
            'service_date' => $start->toDateString(),
            'starts_at' => $start->utc(),
            'ends_at' => $start->addHour()->utc(),
        ]);
    }
});

/**
 * Payload booking ruangan standar pada 2026-12-02 10:00–11:00 WIB.
 *
 * @return array<string, mixed>
 */
function resetCooldownRoomPayload(Facility $facility): array
{
    return [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
        'purpose' => 'Rapat koordinasi',
        'contact_phone' => '081377788899',
    ];
}

test('an admin can reset a user cooldown and it is audited', function () {
    expect(app(NoShowPolicyService::class)->evaluate($this->target)['is_restricted'])->toBeTrue();

    $this->actingAs($this->admin)
        ->from(route('admin.users.edit', $this->target->id))
        ->post(route('admin.users.reset-cooldown', $this->target->id), [
            'reason' => 'Sudah dikonfirmasi hadir ke petugas.',
        ])
        ->assertRedirect(route('admin.users.edit', $this->target->id))
        ->assertSessionHas('success');

    expect($this->target->fresh()->booking_cooldown_reset_at)->not->toBeNull();

    $audit = AuditLog::query()->where('action', 'user.cooldown_reset')->first();

    expect($audit)->not->toBeNull()
        ->and((int) $audit->user_id)->toBe($this->admin->id)
        ->and((int) $audit->auditable_id)->toBe($this->target->id)
        ->and($audit->new_values['reason'] ?? null)->toBe('Sudah dikonfirmasi hadir ke petugas.')
        ->and($audit->new_values['booking_cooldown_reset_at'] ?? null)->not->toBeNull();

    $status = app(NoShowPolicyService::class)->evaluate($this->target->fresh());

    expect($status['recent_no_show_count'])->toBe(0)
        ->and($status['is_restricted'])->toBeFalse();
});

test('the user can book again immediately after the cooldown reset', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.users.reset-cooldown', $this->target->id))
        ->assertRedirect();

    // Instance di memori test basi; request produksi selalu memuat user segar.
    $this->actingAs($this->target->fresh())
        ->postJson('/bookings', resetCooldownRoomPayload($this->facility))
        ->assertCreated();
});

test('resetting the cooldown of an admin account is forbidden', function () {
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.users.reset-cooldown', $otherAdmin->id))
        ->assertForbidden();

    expect($otherAdmin->fresh()->booking_cooldown_reset_at)->toBeNull()
        ->and(AuditLog::query()->where('action', 'user.cooldown_reset')->count())->toBe(0);
});

test('a non-admin cannot reset a user cooldown', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.users.reset-cooldown', $this->target->id))
        ->assertForbidden();

    expect($this->target->fresh()->booking_cooldown_reset_at)->toBeNull();
});

test('a reset reason longer than 255 characters is rejected', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.users.edit', $this->target->id))
        ->post(route('admin.users.reset-cooldown', $this->target->id), [
            'reason' => str_repeat('a', 256),
        ])
        ->assertRedirect(route('admin.users.edit', $this->target->id))
        ->assertSessionHasErrors('reason');

    expect($this->target->fresh()->booking_cooldown_reset_at)->toBeNull();
});
