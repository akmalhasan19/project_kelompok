<?php

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    Mail::fake();
});

test('critical flow 1 & 2 & 4: login, room booking, manager approval, and check-in end-to-end', function () {
    $user = User::factory()->user()->create([
        'email' => 'e2e.user@campus.test',
        'password' => 'CampusSpace123!',
    ]);
    $manager = User::factory()->manager()->create([
        'email' => 'e2e.manager@campus.test',
        'password' => 'CampusSpace123!',
    ]);
    $facility = makeAvailabilityFacility();
    $manager->managedFacilities()->attach($facility->id);

    // 1. Login as User
    $this->post('/login', [
        'email' => 'e2e.user@campus.test',
        'password' => 'CampusSpace123!',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    // 2. Book room via wizard endpoint
    $this->get(route('bookings.create', [
        'resource_type' => 'interval',
        'facility_id' => $facility->id,
        'date' => '2026-12-02',
    ]))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Bookings/CreateRoom'));

    $this->post(route('bookings.store'), [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
        'purpose' => 'E2E Presentasi Proyek',
        'contact_name' => $user->name,
        'contact_phone' => '081234567890',
    ])->assertRedirect();

    $reservation = Reservation::query()->firstOrFail();
    expect($reservation->status)->toBe(ReservationStatus::Pending);

    // 3. Logout user, login as Manager, approve reservation
    $this->post('/logout')->assertRedirect('/');

    $this->post('/login', [
        'email' => 'e2e.manager@campus.test',
        'password' => 'CampusSpace123!',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($manager);

    $this->get(route('manager.reservations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->component('Manager/ReservationQueue')
            ->has('reservations.data', 1)
            ->where('reservations.data.0.code', $reservation->code));

    $this->post(route('manager.reservations.approve', $reservation), [
        'notes' => 'Disetujui untuk kegiatan presentasi.',
    ])->assertRedirect(route('manager.reservations.index'));

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved);
    expect(Notification::query()->where('user_id', $user->id)->where('type', 'reservation_approved')->count())->toBe(1);

    // 4. Advance time to check-in window (09:45 WIB) and check in as User
    $this->travelTo(CarbonImmutable::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $this->actingAs($user)
        ->post(route('bookings.check-in', $reservation))
        ->assertRedirect(route('bookings.show', $reservation));

    $fresh = $reservation->fresh();
    expect($fresh->status)->toBe(ReservationStatus::CheckedIn)
        ->and($fresh->checked_in_at)->not->toBeNull()
        ->and(AuditLog::query()->where('auditable_id', $reservation->id)->count())->toBeGreaterThanOrEqual(3);
});

test('critical flow 3: canteen slot booking auto-approves, claims table, and supports check-in', function () {
    $user = User::factory()->user()->create([
        'email' => 'e2e.canteen@campus.test',
        'password' => 'CampusSpace123!',
    ]);
    $canteen = Canteen::factory()->create([
        'name' => 'Kantin E2E',
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
        'no_show_grace_minutes' => 15,
    ]);
    $table = CanteenTable::factory()->fourSeats()->create([
        'canteen_id' => $canteen->id,
        'code' => 'E-01',
    ]);
    $slot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'label' => '12:00–12:30',
        'start_time' => '12:00:00',
        'end_time' => '12:30:00',
    ]);

    $this->post('/login', [
        'email' => 'e2e.canteen@campus.test',
        'password' => 'CampusSpace123!',
    ])->assertRedirect(route('dashboard'));

    $this->get(route('bookings.create', [
        'resource_type' => 'table_slot',
        'canteen_id' => $canteen->id,
        'date' => '2026-12-02',
        'participants' => 4,
    ]))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Bookings/CreateCanteen'));

    $this->post(route('bookings.store'), [
        'resource_type' => 'table_slot',
        'resource_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
        'participant_count' => 4,
        'purpose' => 'Makan siang E2E',
    ])->assertRedirect();

    $reservation = Reservation::query()->firstOrFail();
    expect($reservation->status)->toBe(ReservationStatus::Approved)
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->whereNull('released_at')->count())->toBe(1);

    // Advance to check-in window (11:45 WIB)
    $this->travelTo(CarbonImmutable::parse('2026-12-02 11:45', 'Asia/Jakarta'));

    // Mahasiswa tidak bisa self-check-in untuk reservasi kantin (wajib via petugas/scanner)
    $this->actingAs($user)
        ->post(route('bookings.check-in', $reservation))
        ->assertForbidden();

    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($canteen);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $reservation->id,
            'method' => 'qr_scan',
            'canteen_id' => $canteen->id,
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::CheckedIn);
});
