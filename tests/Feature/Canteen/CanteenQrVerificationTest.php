<?php

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\CanteenQrPayloadService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();
});

/**
 * Kantin + meja M-01 + slot 10:00–10:30 WIB untuk skenario verifikasi end-to-end.
 *
 * @param  array<string, mixed>  $canteenOverrides
 * @return array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}
 */
function qrVerificationCanteenSet(array $canteenOverrides = []): array
{
    $canteen = Canteen::factory()->create([
        'name' => 'Kantin Berkah',
        'no_show_grace_minutes' => 15,
        ...$canteenOverrides,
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
 * Reservasi meja kantin pada 2 Desember 2026 pukul 10:00–10:30 WIB.
 *
 * @param  array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}  $scenario
 * @param  array<string, mixed>  $overrides
 */
function qrVerificationBooking(array $scenario, array $overrides = []): Reservation
{
    return Reservation::factory()->canteen()->approved()->create([
        'user_id' => User::factory()->user()->create([
            'name' => 'Siti Mahasiswa',
            'nim_nip' => '2024002001',
        ])->getKey(),
        'canteen_table_id' => $scenario['table']->getKey(),
        'time_slot_id' => $scenario['slot']->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
        ...$overrides,
    ]);
}

function qrVerificationSignedPayload(Reservation $reservation): string
{
    return app(CanteenQrPayloadService::class)->buildPayload($reservation);
}

test('canteen reservations automatically generate unique 64-char token and 6-char pin while room reservations do not', function () {
    $scenario = qrVerificationCanteenSet();
    $user = User::factory()->user()->create();

    $firstCanteen = Reservation::query()->create([
        'user_id' => $user->getKey(),
        'canteen_table_id' => $scenario['table']->getKey(),
        'time_slot_id' => $scenario['slot']->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
        'status' => ReservationStatus::Approved,
        'participant_count' => 2,
    ]);

    $secondCanteen = Reservation::query()->create([
        'user_id' => $user->getKey(),
        'canteen_table_id' => $scenario['table']->getKey(),
        'time_slot_id' => $scenario['slot']->getKey(),
        'service_date' => '2026-12-03',
        'starts_at' => CarbonImmutable::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-03 10:30', 'Asia/Jakarta')->utc(),
        'status' => ReservationStatus::Approved,
        'participant_count' => 2,
    ]);

    $room = Reservation::factory()->approved()->create([
        'user_id' => $user->getKey(),
        'facility_id' => makeAvailabilityFacility()->getKey(),
    ]);

    expect($firstCanteen->check_in_token)->toMatch('/^[0-9a-f]{64}$/')
        ->and($secondCanteen->check_in_token)->toMatch('/^[0-9a-f]{64}$/')
        ->and($firstCanteen->check_in_token)->not->toBe($secondCanteen->check_in_token)
        ->and($firstCanteen->check_in_pin)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/')
        ->and($secondCanteen->check_in_pin)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/')
        ->and($room->check_in_token)->toBeNull()
        ->and($room->check_in_pin)->toBeNull();
});

test('regular users receive 403 on all canteen scanner routes and cannot self check-in a canteen booking', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = qrVerificationCanteenSet();
    $student = User::factory()->user()->create();
    $reservation = qrVerificationBooking($scenario, ['user_id' => $student->getKey()]);

    $this->actingAs($student)->get(route('canteen.scanner.index'))->assertForbidden();
    $this->actingAs($student)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($reservation),
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertForbidden();
    $this->actingAs($student)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $reservation->getKey(),
            'method' => 'qr_scan',
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertForbidden();
    $this->actingAs($student)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertForbidden();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved);
});

test('canteen staff is scoped to assigned canteen while admin can verify and check in across all canteens', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $canteenA = qrVerificationCanteenSet(['name' => 'Kantin Utara']);
    $canteenB = qrVerificationCanteenSet(['name' => 'Kantin Selatan']);

    $bookingA = qrVerificationBooking($canteenA);
    $bookingB = qrVerificationBooking($canteenB);

    $staffA = User::factory()->canteenStaff()->create();
    $staffA->assignedCanteens()->attach($canteenA['canteen']);

    $admin = User::factory()->admin()->create();

    // Staff A memindai QR milik Kantin B pada konteks Kantin A -> wrong_canteen
    $this->actingAs($staffA)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($bookingB),
            'canteen_id' => $canteenA['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'wrong_canteen')
        ->assertJsonPath('can_confirm_check_in', false);

    // Staff A mencoba check-in booking Kantin B -> 403 Forbidden
    $this->actingAs($staffA)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $bookingB->getKey(),
            'method' => 'qr_scan',
            'canteen_id' => $canteenA['canteen']->getKey(),
        ])
        ->assertForbidden();

    // Admin dapat verifikasi & check-in di Kantin A maupun Kantin B
    $this->actingAs($admin)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($bookingA),
            'canteen_id' => $canteenA['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'valid_ready_checkin');

    $this->actingAs($admin)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $bookingA->getKey(),
            'method' => 'qr_scan',
            'canteen_id' => $canteenA['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);

    $this->actingAs($admin)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $bookingB->getKey(),
            'method' => 'qr_scan',
            'canteen_id' => $canteenB['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);
});

test('verify endpoint covers all verification status classifications including active table claim re-scan', function () {
    $scenario = qrVerificationCanteenSet(['name' => 'Kantin Utama']);
    $otherScenario = qrVerificationCanteenSet(['name' => 'Kantin Timur']);

    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    // 1. too_early (09:00 WIB, window buka 09:30 WIB)
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));
    $approved = qrVerificationBooking($scenario);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($approved),
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'too_early')
        ->assertJsonPath('can_confirm_check_in', false);

    // 2. valid_ready_checkin (09:45 WIB, dalam window)
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));
    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($approved),
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'valid_ready_checkin')
        ->assertJsonPath('is_valid_claim', true)
        ->assertJsonPath('can_confirm_check_in', true);

    // 3. valid_already_checked_in (scan ulang saat slot aktif 10:10 WIB untuk bukti sengketa meja)
    $this->travelTo(Carbon::parse('2026-12-02 10:10', 'Asia/Jakarta'));
    $checkedIn = qrVerificationBooking($scenario, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'checked_in_by' => $staff->getKey(),
        'check_in_method' => 'qr_scan',
    ]);

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($checkedIn),
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'valid_already_checked_in')
        ->assertJsonPath('is_valid_claim', true)
        ->assertJsonPath('can_confirm_check_in', false);

    // 4. cancelled_or_rejected
    $cancelled = qrVerificationBooking($scenario, ['status' => ReservationStatus::Cancelled]);
    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($cancelled),
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'cancelled_or_rejected')
        ->assertJsonPath('is_valid_claim', false);

    // 5. wrong_canteen
    $foreign = qrVerificationBooking($otherScenario);
    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($foreign),
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'wrong_canteen');

    // 6. invalid_token (tampered signature)
    $rawPayload = qrVerificationSignedPayload($approved);
    $tamperedPayload = substr($rawPayload, 0, -1).($rawPayload[strlen($rawPayload) - 1] === '0' ? '1' : '0');
    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => $tamperedPayload,
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'invalid_token')
        ->assertJsonPath('reservation_id', null);

    // 7. expired_or_noshow (lewat grace period 10:20 WIB)
    $this->travelTo(Carbon::parse('2026-12-02 10:20', 'Asia/Jakarta'));
    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'qr_payload' => qrVerificationSignedPayload($approved),
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'expired_or_noshow')
        ->assertJsonPath('can_confirm_check_in', false);
});

test('check-in via QR and manual PIN records audit trail, status history, and rejects double check-in with 409', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:50', 'Asia/Jakarta'));

    $scenario = qrVerificationCanteenSet();
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $qrBooking = qrVerificationBooking($scenario);
    $pinBooking = qrVerificationBooking($scenario);

    // Check-in 1: via QR scan
    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $qrBooking->getKey(),
            'method' => 'qr_scan',
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value)
        ->assertJsonPath('reservation.check_in_method', 'qr_scan');

    $qrBooking->refresh();

    expect($qrBooking->checked_in_at)->not->toBeNull()
        ->and($qrBooking->checked_in_by)->toBe($staff->getKey())
        ->and($qrBooking->check_in_method)->toBe('qr_scan');

    expect(ReservationStatusHistory::query()
        ->where('reservation_id', $qrBooking->getKey())
        ->where('to_status', ReservationStatus::CheckedIn->value)
        ->exists())->toBeTrue();

    expect(AuditLog::query()
        ->where('action', 'reservation.checked_in')
        ->where('auditable_type', Reservation::class)
        ->where('auditable_id', $qrBooking->getKey())
        ->where('user_id', $staff->getKey())
        ->exists())->toBeTrue();

    // Double check-in harus mengembalikan HTTP 409
    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $qrBooking->getKey(),
            'method' => 'qr_scan',
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertStatus(409);

    // Check-in 2: verify PIN manual lalu konfirmasi check-in dengan method manual_code
    $verifyResponse = $this->actingAs($staff)
        ->postJson(route('canteen.scanner.verify'), [
            'manual_code' => (string) $pinBooking->check_in_pin,
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('status_code', 'valid_ready_checkin');

    $this->actingAs($staff)
        ->postJson(route('canteen.scanner.check-in'), [
            'reservation_id' => $verifyResponse->json('reservation_id'),
            'method' => 'manual_code',
            'canteen_id' => $scenario['canteen']->getKey(),
        ])
        ->assertOk()
        ->assertJsonPath('reservation.check_in_method', 'manual_code');

    expect($pinBooking->fresh()->check_in_method)->toBe('manual_code')
        ->and($pinBooking->fresh()->checked_in_by)->toBe($staff->getKey());
});

test('canteen verify endpoint enforces throttle:canteen-verify rate limit with HTTP 429', function () {
    config()->set('booking.rate_limits.canteen_verify', 2);

    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = qrVerificationCanteenSet();
    $reservation = qrVerificationBooking($scenario);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($scenario['canteen']);

    $payload = [
        'qr_payload' => qrVerificationSignedPayload($reservation),
        'canteen_id' => $scenario['canteen']->getKey(),
    ];

    $this->actingAs($staff)->postJson(route('canteen.scanner.verify'), $payload)->assertOk();
    $this->actingAs($staff)->postJson(route('canteen.scanner.verify'), $payload)->assertOk();
    $this->actingAs($staff)->postJson(route('canteen.scanner.verify'), $payload)->assertStatus(429);
});

test('regression: regular user can still self check-in an approved room reservation within the check-in window', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:50', 'Asia/Jakarta'));

    $student = User::factory()->user()->create();
    $roomReservation = Reservation::factory()->approved()->create([
        'user_id' => $student->getKey(),
        'facility_id' => makeAvailabilityFacility()->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($student)
        ->postJson(route('bookings.check-in', $roomReservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);

    $roomReservation->refresh();

    expect($roomReservation->status)->toBe(ReservationStatus::CheckedIn)
        ->and($roomReservation->checked_in_by)->toBe($student->getKey())
        ->and($roomReservation->check_in_method)->toBe('self');
});
