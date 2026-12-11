<?php

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = Facility::factory()->create(['capacity' => 20]);
    $this->admin = User::factory()->admin()->create();
    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);
    $this->owner = User::factory()->user()->create();
});

/**
 * Reservasi ruangan 2026-12-02 10:00–11:00 WIB pada fasilitas uji.
 *
 * @param  array<string, mixed>  $overrides
 */
function makeBlackoutImpactReservation(
    Facility $facility,
    User $owner,
    string $status = 'pending',
    array $overrides = [],
): Reservation {
    $factory = match ($status) {
        'approved' => Reservation::factory()->approved(),
        'checked_in' => Reservation::factory()->checkedIn(),
        default => Reservation::factory()->pending(),
    };

    return $factory->create(array_merge([
        'user_id' => $owner->id,
        'facility_id' => $facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 5,
    ], $overrides));
}

/**
 * Blackout pada fasilitas uji dengan batas waktu lokal WIB.
 */
function makeBlackoutImpactBlackout(
    Facility $facility,
    User $creator,
    string $startsAt = '2026-12-02 09:30',
    string $endsAt = '2026-12-02 12:00',
): BlackoutDate {
    return BlackoutDate::factory()->create([
        'facility_id' => $facility->id,
        'title' => 'Pemeliharaan Ruang',
        'starts_at' => CarbonImmutable::parse($startsAt, 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse($endsAt, 'Asia/Jakarta')->utc(),
        'created_by' => $creator->id,
    ]);
}

test('daftar blackout admin dan manager memuat reservasi terdampak yang tepat', function () {
    $impacted = makeBlackoutImpactReservation($this->facility, $this->owner);
    $blackout = makeBlackoutImpactBlackout($this->facility, $this->admin);
    makeBlackoutImpactBlackout($this->facility, $this->admin, '2026-12-03 09:00', '2026-12-03 10:00');

    $this->actingAs($this->admin)
        ->get(route('admin.facilities.edit', $this->facility))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Facilities/Form')
            ->has('blackouts', 2)
            ->where('blackouts.0.id', $blackout->id)
            ->has('blackouts.0.affected_reservations', 1)
            ->where('blackouts.0.affected_reservations.0.id', $impacted->id)
            ->where('blackouts.0.affected_reservations.0.user_name', $this->owner->name)
            ->where('blackouts.0.affected_reservations.0.status', 'pending')
            ->where('blackouts.0.affected_reservations.0.can_resolve', true)
            ->where('blackouts.0.affected_reservations.0.resolve_action_label', 'Tolak')
            ->where('blackouts.1.affected_reservations', [])
        );

    // Manager: urutan `latest('starts_at')` menempatkan blackout 3 Des di depan.
    $this->actingAs($this->manager)
        ->get(route('manager.blackouts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/Blackouts')
            ->has('blackouts.data', 2)
            ->where('blackouts.data.0.affected_reservations', [])
            ->where('blackouts.data.1.id', $blackout->id)
            ->has('blackouts.data.1.affected_reservations', 1)
            ->where('blackouts.data.1.affected_reservations.0.id', $impacted->id)
        );
});

test('admin menerima flash warning saat blackout baru menabrak reservasi aktif', function () {
    makeBlackoutImpactReservation($this->facility, $this->owner);

    $this->actingAs($this->admin)
        ->post(route('admin.facilities.blackouts.store', $this->facility), [
            'title' => 'Pemeliharaan mendadak',
            'starts_at' => '2026-12-02T09:00',
            'ends_at' => '2026-12-02T12:00',
        ])
        ->assertRedirect()
        ->assertSessionHas('warning');

    expect(Notification::query()->where('user_id', $this->owner->id)->where('type', 'blackout_impact')->count())->toBe(1);
});

test('manager ter-assign me-resolve reservasi pending menjadi rejected dengan audit dan notifikasi', function () {
    $reservation = makeBlackoutImpactReservation($this->facility, $this->owner);
    $blackout = makeBlackoutImpactBlackout($this->facility, $this->admin);

    $this->actingAs($this->manager)
        ->postJson(route('manager.blackouts.resolve', [
            'blackout' => $blackout->id,
            'reservation' => $reservation->id,
        ]), ['reason' => 'Ruangan dipakai untuk pemeliharaan terjadwal.'])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Rejected->value);

    $reservation->refresh();

    $audit = AuditLog::query()
        ->where('action', 'reservation.rejected')
        ->where('auditable_id', $reservation->id)
        ->sole();

    expect($reservation->status)->toBe(ReservationStatus::Rejected)
        ->and($reservation->rejection_reason)->toBe('Ruangan dipakai untuk pemeliharaan terjadwal.')
        ->and($reservation->histories()->where('to_status', 'rejected')->count())->toBe(1)
        ->and($audit->new_values['blackout_id'])->toBe($blackout->id)
        ->and($audit->new_values['triggered_by'])->toBe('blackout:resolve')
        ->and(Notification::query()
            ->where('user_id', $this->owner->id)
            ->where('type', 'reservation_rejected')
            ->count())->toBe(1);
});

test('manager me-resolve reservasi approved mendekati waktu mulai menjadi cancelled tanpa cutoff 2 jam', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 09:30', 'Asia/Jakarta'));

    $reservation = makeBlackoutImpactReservation($this->facility, $this->owner, 'approved');
    $blackout = makeBlackoutImpactBlackout($this->facility, $this->admin);

    $this->actingAs($this->manager)
        ->postJson(route('manager.blackouts.resolve', [
            'blackout' => $blackout->id,
            'reservation' => $reservation->id,
        ]))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Cancelled->value);

    $reservation->refresh();

    $audit = AuditLog::query()
        ->where('action', 'reservation.cancelled')
        ->where('auditable_id', $reservation->id)
        ->sole();

    expect($reservation->status)->toBe(ReservationStatus::Cancelled)
        ->and($reservation->cancellation_reason)->toBe('Dibatalkan karena jadwal blackout: Pemeliharaan Ruang.')
        ->and($reservation->histories()->where('to_status', 'cancelled')->count())->toBe(1)
        ->and($audit->new_values['blackout_id'])->toBe($blackout->id)
        ->and(Notification::query()
            ->where('user_id', $this->owner->id)
            ->where('type', 'reservation_cancelled')
            ->count())->toBe(1);
});

test('admin dapat me-resolve reservasi pending dan approved lewat route fasilitas', function () {
    $pending = makeBlackoutImpactReservation($this->facility, $this->owner);
    $approved = makeBlackoutImpactReservation($this->facility, $this->owner, 'approved');
    $blackout = makeBlackoutImpactBlackout($this->facility, $this->admin);

    foreach ([[$pending, ReservationStatus::Rejected], [$approved, ReservationStatus::Cancelled]] as [$reservation, $expected]) {
        $this->actingAs($this->admin)
            ->postJson(route('admin.facilities.blackouts.resolve', [
                'facility' => $this->facility->id,
                'blackout' => $blackout->id,
                'reservation' => $reservation->id,
            ]))
            ->assertOk()
            ->assertJsonPath('reservation.status', $expected->value);

        expect($reservation->fresh()->status)->toBe($expected);
    }
});

test('aktor tanpa wewenang ditolak saat me-resolve reservasi terdampak', function () {
    $reservation = makeBlackoutImpactReservation($this->facility, $this->owner);
    $blackout = makeBlackoutImpactBlackout($this->facility, $this->admin);
    $otherManager = User::factory()->manager()->create();

    $url = route('manager.blackouts.resolve', [
        'blackout' => $blackout->id,
        'reservation' => $reservation->id,
    ]);

    foreach ([
        $otherManager,
        User::factory()->user()->create(),
        User::factory()->canteenStaff()->create(),
    ] as $actor) {
        $this->actingAs($actor)->postJson($url)->assertForbidden();
    }

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Pending);
});

test('resolusi menolak status checked-in, reservasi tanpa irisan, dan request kedua', function () {
    $blackout = makeBlackoutImpactBlackout($this->facility, $this->admin);

    $checkedIn = makeBlackoutImpactReservation($this->facility, $this->owner, 'checked_in');

    $this->actingAs($this->manager)
        ->postJson(route('manager.blackouts.resolve', [
            'blackout' => $blackout->id,
            'reservation' => $checkedIn->id,
        ]))
        ->assertStatus(409);

    expect($checkedIn->fresh()->status)->toBe(ReservationStatus::CheckedIn);

    $outside = makeBlackoutImpactReservation($this->facility, $this->owner, 'pending', [
        'starts_at' => CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->manager)
        ->postJson(route('manager.blackouts.resolve', [
            'blackout' => $blackout->id,
            'reservation' => $outside->id,
        ]))
        ->assertStatus(409);

    expect($outside->fresh()->status)->toBe(ReservationStatus::Pending);

    $pending = makeBlackoutImpactReservation($this->facility, $this->owner);
    $url = route('manager.blackouts.resolve', [
        'blackout' => $blackout->id,
        'reservation' => $pending->id,
    ]);

    $this->actingAs($this->manager)->postJson($url)->assertOk();
    $this->actingAs($this->manager)->postJson($url)->assertStatus(409);

    expect($pending->fresh()->status)->toBe(ReservationStatus::Rejected)
        ->and($pending->histories()->where('to_status', 'rejected')->count())->toBe(1);
});
