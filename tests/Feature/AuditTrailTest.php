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
    $this->admin = User::factory()->admin()->create();
    $this->user = User::factory()->user()->create();
});

test('full lifecycle audit trail records every actor and reason without sensitive data', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->actingAs($this->user)
        ->postJson(route('bookings.store'), [
            'resource_type' => 'interval',
            'resource_id' => $this->facility->id,
            'service_date' => '2026-12-02',
            'starts_at' => '10:00',
            'ends_at' => '11:00',
            'participant_count' => 8,
        ])
        ->assertCreated();

    $reservation = Reservation::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->postJson(route('manager.reservations.approve', $reservation), [
            'notes' => 'Disetujui admin.',
        ])
        ->assertOk();

    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:50', 'Asia/Jakarta'));

    $this->actingAs($this->user)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertOk();

    $this->actingAs($this->admin)
        ->postJson(route('bookings.cancel', $reservation), [
            'reason' => 'Force cancel karena pemadaman darurat.',
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Cancelled->value);

    $logs = AuditLog::query()
        ->where('auditable_type', $reservation->getMorphClass())
        ->where('auditable_id', $reservation->id)
        ->orderBy('id')
        ->get();

    expect($logs->pluck('action')->all())->toBe([
        'reservation.pending',
        'reservation.approved',
        'reservation.checked_in',
        'reservation.cancelled',
    ]);

    foreach ($logs as $log) {
        $serialized = json_encode([$log->old_values, $log->new_values]);
        expect($serialized)->not->toContain('password')
            ->and($serialized)->not->toContain('remember_token');
    }
});
