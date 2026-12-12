<?php

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    Mail::fake();

    $this->facility = makeAvailabilityFacility(['capacity' => 20]);
    $this->otherFacility = makeAvailabilityFacility();

    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);

    $this->applicant = User::factory()->user()->create([
        'name' => 'Sinta Queue',
        'email' => 'sinta.queue@students.untidar.ac.id',
        'nim_nip' => '9988776655',
    ]);
    $this->otherApplicant = User::factory()->user()->create([
        'name' => 'Budi Lain',
        'email' => 'budi.lain@students.untidar.ac.id',
        'nim_nip' => '1112223334',
    ]);

    $this->targetReservation = Reservation::factory()->pending()->create([
        'user_id' => $this->applicant->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 10,
        'purpose' => 'KoordinasiQueue mingguan',
    ]);

    Reservation::factory()->pending()->create([
        'user_id' => $this->otherApplicant->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 10,
        'purpose' => 'Diskusi umum kampus',
    ]);

    Reservation::factory()->pending()->create([
        'user_id' => $this->applicant->id,
        'facility_id' => $this->otherFacility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 10,
        'purpose' => 'Kunjungan lain gedung',
    ]);
});

test('queue search q matches by reservation code', function () {
    $this->actingAs($this->manager)
        ->get(route('manager.reservations.index', ['q' => $this->targetReservation->code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $this->targetReservation->code)
            ->where('filters.q', $this->targetReservation->code)
        );
});

test('queue search q matches by applicant name', function () {
    $this->actingAs($this->manager)
        ->get(route('manager.reservations.index', ['q' => 'Sinta Queue']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $this->targetReservation->code)
            ->where('filters.q', 'Sinta Queue')
        );
});

test('queue search q matches by applicant nim nip', function () {
    $this->actingAs($this->manager)
        ->get(route('manager.reservations.index', ['q' => '998877']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $this->targetReservation->code)
            ->where('filters.q', '998877')
        );
});

test('queue search q matches by reservation purpose', function () {
    $this->actingAs($this->manager)
        ->get(route('manager.reservations.index', ['q' => 'KoordinasiQueue']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $this->targetReservation->code)
            ->where('filters.q', 'KoordinasiQueue')
        );
});

test('queue search q keeps the manager facility scope', function () {
    // Reservasi tak-terassign milik pemohon yang sama juga cocok dengan q,
    // tetapi tidak boleh bocor melalui grup OR pencarian.
    $this->actingAs($this->manager)
        ->get(route('manager.reservations.index', ['q' => 'Sinta Queue']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $this->targetReservation->code)
            ->where('reservations.data.0.resource_name', $this->facility->name)
        );
});

test('approval with notes records history audit and notification body', function () {
    $notes = 'Silakan ambil kunci di pos Gedung A.';

    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $this->targetReservation), [
            'notes' => $notes,
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Approved->value);

    expect($this->targetReservation->fresh()->status)->toBe(ReservationStatus::Approved);

    $history = ReservationStatusHistory::query()
        ->where('reservation_id', $this->targetReservation->id)
        ->where('to_status', ReservationStatus::Approved->value)
        ->latest('id')
        ->first();

    expect($history)->not->toBeNull()
        ->and($history->reason)->toBe($notes)
        ->and($history->metadata)->toMatchArray(['notes' => $notes]);

    $audit = AuditLog::query()
        ->where('action', 'reservation.approved')
        ->where('auditable_id', $this->targetReservation->id)
        ->latest('id')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit?->new_values['notes'] ?? null)->toBe($notes);

    $notification = Notification::query()
        ->where('user_id', $this->applicant->id)
        ->where('type', 'reservation_approved')
        ->latest('id')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->body)->toContain('Catatan manager: '.$notes);
});

test('approval without notes still succeeds', function () {
    $this->actingAs($this->manager)
        ->postJson(route('manager.reservations.approve', $this->targetReservation), [])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Approved->value);

    expect($this->targetReservation->fresh()->status)->toBe(ReservationStatus::Approved);

    $history = ReservationStatusHistory::query()
        ->where('reservation_id', $this->targetReservation->id)
        ->where('to_status', ReservationStatus::Approved->value)
        ->latest('id')
        ->first();

    $notification = Notification::query()
        ->where('user_id', $this->applicant->id)
        ->where('type', 'reservation_approved')
        ->latest('id')
        ->first();

    expect($history)->not->toBeNull()
        ->and($history->reason)->toBeNull()
        ->and($history->metadata)->toBeNull()
        ->and($notification)->not->toBeNull()
        ->and($notification->body)->not->toContain('Catatan manager');
});
