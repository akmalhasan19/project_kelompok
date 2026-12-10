<?php

use App\Enums\ReservationStatus;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\CanteenQrPayloadService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Kantin + meja M-01 + slot 10:00–10:30.
 *
 * @param  array<string, mixed>  $overrides
 * @return array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}
 */
function scannerCanteenSet(array $overrides = []): array
{
    $canteen = Canteen::factory()->create([
        'no_show_grace_minutes' => 15,
        ...$overrides,
    ]);

    $table = CanteenTable::factory()->create([
        'canteen_id' => $canteen->getKey(),
        'code' => 'M-01',
        'zone' => 'Tengah',
        'seat_count' => 4,
    ]);

    $slot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->getKey(),
        'label' => '10:00–10:30',
        'start_time' => '10:00:00',
        'end_time' => '10:30:00',
    ]);

    return ['canteen' => $canteen, 'table' => $table, 'slot' => $slot];
}

/**
 * Reservasi kantin pada 2 Desember 2026 pukul 10:00–10:30 WIB.
 *
 * @param  array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}  $scenario
 * @param  array<string, mixed>  $overrides
 */
function scannerReservation(array $scenario, array $overrides = []): Reservation
{
    return Reservation::factory()->canteen()->approved()->create([
        'user_id' => User::factory()->user()->create([
            'name' => 'Budi Mahasiswa',
            'nim_nip' => '2024001001',
        ])->getKey(),
        'canteen_table_id' => $scenario['table']->getKey(),
        'time_slot_id' => $scenario['slot']->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
        ...$overrides,
    ]);
}

function scannerPayload(Reservation $reservation): string
{
    return app(CanteenQrPayloadService::class)->buildPayload($reservation);
}

test('guests are redirected from the canteen scanner', function () {
    $this->get(route('canteen.scanner.index'))->assertRedirect('/login');
    $this->postJson(route('canteen.scanner.verify'), ['manual_code' => 'X'])->assertUnauthorized();
});

test('regular users and managers cannot use the canteen scanner', function () {
    $reservation = scannerReservation(scannerCanteenSet());

    foreach ([User::factory()->user()->create(), User::factory()->manager()->create()] as $actor) {
        $this->actingAs($actor)->get(route('canteen.scanner.index'))->assertForbidden();
        $this->actingAs($actor)
            ->postJson(route('canteen.scanner.verify'), ['manual_code' => 'ABC234'])
            ->assertForbidden();
        $this->actingAs($actor)
            ->postJson(route('canteen.scanner.check-in'), [
                'reservation_id' => $reservation->getKey(),
                'method' => 'qr_scan',
            ])
            ->assertForbidden();
    }
});

test('canteen staff only see the canteens they are assigned to', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $assigned = scannerCanteenSet(['name' => 'Kantin Berkah']);
    scannerCanteenSet(['name' => 'Kantin Puputan']);

    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($assigned['canteen']);

    $this->actingAs($staff)
        ->get(route('canteen.scanner.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Canteen/Scanner')
            ->has('canteens', 1)
            ->where('canteens.0.id', $assigned['canteen']->id)
            ->where('selectedCanteenId', $assigned['canteen']->id)
            ->where('today', '2026-12-02')
        );
});

test('admins see every active canteen and can select one', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $first = scannerCanteenSet(['name' => 'Kantin A']);
    $second = scannerCanteenSet(['name' => 'Kantin B']);
    scannerCanteenSet(['name' => 'Kantin Arsip', 'is_active' => false]);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('canteen.scanner.index', ['canteen_id' => $second['canteen']->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('canteens', 2)
            ->where('selectedCanteenId', $second['canteen']->id)
        );

    $this->actingAs($admin)
        ->get(route('canteen.scanner.index', ['canteen_id' => $first['canteen']->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCanteenId', $first['canteen']->id)
        );
});

test('the scanner only lists today bookings of the selected canteen', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $assigned = scannerCanteenSet(['name' => 'Kantin Berkah']);
    $other = scannerCanteenSet(['name' => 'Kantin Puputan']);

    $today = scannerReservation($assigned);
    scannerReservation($other);
    scannerReservation($assigned, [
        'service_date' => '2026-12-01',
        'starts_at' => CarbonImmutable::parse('2026-12-01 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-01 10:30', 'Asia/Jakarta')->utc(),
    ]);

    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($assigned['canteen']);

    $this->actingAs($staff)
        ->get(route('canteen.scanner.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('reservations', 1)
            ->where('reservations.0.id', $today->id)
            ->where('reservations.0.table_code', 'M-01')
            ->where('reservations.0.student_name', 'Budi Mahasiswa')
            ->where('reservations.0.can_confirm_check_in', true)
        );
});

test('a qr query parameter is verified immediately on page load', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = scannerCanteenSet();
    $reservation = scannerReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $this->actingAs($staff)
        ->get(route('canteen.scanner.index', ['qr' => scannerPayload($reservation)]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('initialVerification.status_code', 'valid_ready_checkin')
            ->where('initialVerification.reservation_id', $reservation->id)
            ->where('initialVerification.can_confirm_check_in', true)
        );
});

test('verify returns a json verification result', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = scannerCanteenSet();
    $reservation = scannerReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => scannerPayload($reservation),
            'canteen_id' => $scenario['canteen']->id,
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'valid_ready_checkin')
        ->assertJsonPath('reservation_id', $reservation->id)
        ->assertJsonPath('reservation_summary.table_code', 'M-01');
});

test('verify requires at least one scanner input', function () {
    $staff = User::factory()->canteenStaff()->create();

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('qr_payload');
});

test('verify rejects a canteen the staff is not assigned to', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $assigned = scannerCanteenSet();
    $other = scannerCanteenSet();
    $reservation = scannerReservation($assigned);

    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($assigned['canteen']);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => scannerPayload($reservation),
            'canteen_id' => $other['canteen']->id,
        ])
        ->assertForbidden();
});

test('verify accepts a manual pin when the canteen is selected', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = scannerCanteenSet();
    $reservation = scannerReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'manual_code' => strtolower((string) $reservation->check_in_pin),
            'canteen_id' => $scenario['canteen']->id,
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'valid_ready_checkin');
});

test('check-in confirms the reservation and records the method', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = scannerCanteenSet();
    $reservation = scannerReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $reservation->getKey(),
            'method' => 'qr_scan',
            'canteen_id' => $scenario['canteen']->id,
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value)
        ->assertJsonPath('reservation.check_in_method', 'qr_scan')
        ->assertJsonPath('reservation.checked_in_by_name', $staff->name);

    $reservation->refresh();

    expect($reservation->status)->toBe(ReservationStatus::CheckedIn)
        ->and($reservation->checked_in_by)->toBe($staff->getKey())
        ->and($reservation->check_in_method)->toBe('qr_scan')
        ->and($reservation->checked_in_at)->not->toBeNull();
});

test('check-in also accepts the signed check-in token', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = scannerCanteenSet();
    $reservation = scannerReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'check_in_token' => $reservation->check_in_token,
            'method' => 'manual_code',
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);
});

test('check-in is forbidden for staff of another canteen', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $assigned = scannerCanteenSet();
    $other = scannerCanteenSet();
    $reservation = scannerReservation($other);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($assigned['canteen']);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $reservation->getKey(),
            'method' => 'qr_scan',
        ])
        ->assertForbidden();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved);
});

test('a second check-in returns 409', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = scannerCanteenSet();
    $reservation = scannerReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $payload = [
        'reservation_id' => $reservation->getKey(),
        'method' => 'qr_scan',
    ];

    $this->actingAs($staff)->postJson(route('canteen.scanner.check-in'), $payload)->assertOk();
    $this->actingAs($staff)->postJson(route('canteen.scanner.check-in'), $payload)->assertStatus(409);
});

test('check-in rejects a room reservation', function () {
    $staff = User::factory()->canteenStaff()->create();
    $reservation = Reservation::factory()->approved()->create([
        'facility_id' => makeAvailabilityFacility()->getKey(),
    ]);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $reservation->getKey(),
            'method' => 'qr_scan',
        ])
        ->assertNotFound();
});

test('check-in validates the method and reservation identity', function () {
    $staff = User::factory()->canteenStaff()->create();

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), ['method' => 'teleport'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['method', 'reservation_id']);
});

test('the verify endpoint is rate limited', function () {
    config()->set('booking.rate_limits.canteen_verify', 1);

    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = scannerCanteenSet();
    $reservation = scannerReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $payload = [
        'qr_payload' => scannerPayload($reservation),
        'canteen_id' => $scenario['canteen']->id,
    ];

    $this->actingAs($staff)->postJson(route('canteen.scanner.verify'), $payload)->assertOk();
    $this->actingAs($staff)->postJson(route('canteen.scanner.verify'), $payload)->assertStatus(429);
});
