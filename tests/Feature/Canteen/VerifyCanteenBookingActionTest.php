<?php

use App\Actions\Booking\CheckInReservationAction;
use App\Actions\Booking\VerifyCanteenBookingAction;
use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\CanteenQrPayloadService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Kantin, meja M-01, dan slot 10:00–10:30 untuk skenario verifikasi.
 *
 * @param  array<string, mixed>  $canteenOverrides
 * @return array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}
 */
function verifyCanteenScenario(array $canteenOverrides = []): array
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
 * Reservasi kantin pada 2 Desember 2026 pukul 10:00–10:30 WIB.
 *
 * @param  array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}  $scenario
 * @param  array<string, mixed>  $overrides
 */
function verifyCanteenReservation(array $scenario, array $overrides = []): Reservation
{
    return Reservation::factory()->canteen()->create([
        'user_id' => User::factory()->user()->create([
            'name' => 'Budi Mahasiswa',
            'nim_nip' => '2024001001',
        ])->getKey(),
        'canteen_table_id' => $scenario['table']->getKey(),
        'time_slot_id' => $scenario['slot']->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
        'status' => ReservationStatus::Approved,
        ...$overrides,
    ]);
}

function verifyCanteenPayload(Reservation $reservation): string
{
    return app(CanteenQrPayloadService::class)->buildPayload($reservation);
}

function verifyCanteenAction(): VerifyCanteenBookingAction
{
    return app(VerifyCanteenBookingAction::class);
}

test('a valid qr inside the check-in window is ready for check-in', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $scenario['canteen'], $staff);

    expect($result['status_code'])->toBe('valid_ready_checkin')
        ->and($result['is_valid_claim'])->toBeTrue()
        ->and($result['can_confirm_check_in'])->toBeTrue()
        ->and($result['reservation_id'])->toBe($reservation->getKey())
        ->and($result['reservation_summary'])->toMatchArray([
            'table_code' => 'M-01',
            'canteen_name' => 'Kantin Berkah',
            'student_name' => 'Budi Mahasiswa',
            'student_nim' => '2024001001',
            'window_start_local' => '09:30',
            'window_end_local' => '10:15',
        ]);

    expect(AuditLog::query()->where('action', 'canteen.verify.success')->count())->toBe(1);
});

test('a re-scan while the slot is active proves the rightful table owner', function () {
    $this->travelTo(Carbon::parse('2026-12-02 10:05', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $staff = User::factory()->canteenStaff()->create();
    $reservation = verifyCanteenReservation($scenario, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'checked_in_by' => $staff->getKey(),
        'check_in_method' => 'qr_scan',
    ]);

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $scenario['canteen'], $staff);

    expect($result['status_code'])->toBe('valid_already_checked_in')
        ->and($result['is_valid_claim'])->toBeTrue()
        ->and($result['can_confirm_check_in'])->toBeFalse()
        ->and($result['headline'])->toContain('PEMILIK MEJA')
        ->and($result['message'])->toContain('M-01')
        ->and($result['reservation_summary']['checked_in_by_name'])->toBe($staff->name);
});

test('a scan before the window opens is rejected as too early', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $scenario['canteen']);

    expect($result['status_code'])->toBe('too_early')
        ->and($result['can_confirm_check_in'])->toBeFalse()
        ->and($result['message'])->toContain('09:30');
});

test('a scan after the grace period is rejected as expired', function () {
    $this->travelTo(Carbon::parse('2026-12-02 10:20', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $scenario['canteen']);

    expect($result['status_code'])->toBe('expired_or_noshow')
        ->and($result['message'])->toContain('10:15');
});

test('no-show and completed bookings are reported as inactive', function (ReservationStatus $status) {
    $this->travelTo(Carbon::parse('2026-12-02 10:05', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario, ['status' => $status]);

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $scenario['canteen']);

    expect($result['status_code'])->toBe('expired_or_noshow')
        ->and($result['is_valid_claim'])->toBeFalse();
})->with([
    'no show' => [ReservationStatus::NoShow],
    'expired' => [ReservationStatus::Expired],
    'completed' => [ReservationStatus::Completed],
]);

test('a checked-in booking whose slot already ended is reported as expired', function () {
    $this->travelTo(Carbon::parse('2026-12-02 10:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario, [
        'status' => ReservationStatus::CheckedIn,
        'checked_in_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
    ]);

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $scenario['canteen']);

    expect($result['status_code'])->toBe('expired_or_noshow')
        ->and($result['is_valid_claim'])->toBeFalse();
});

test('cancelled and rejected bookings are refused', function (ReservationStatus $status) {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario, ['status' => $status]);

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $scenario['canteen']);

    expect($result['status_code'])->toBe('cancelled_or_rejected')
        ->and($result['can_confirm_check_in'])->toBeFalse();
})->with([
    'cancelled' => [ReservationStatus::Cancelled],
    'rejected' => [ReservationStatus::Rejected],
]);

test('a booking belonging to another canteen is reported as wrong canteen', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $otherCanteen = Canteen::factory()->create(['name' => 'Kantin Puputan']);
    $reservation = verifyCanteenReservation($scenario);

    $result = verifyCanteenAction()->execute(verifyCanteenPayload($reservation), $otherCanteen);

    expect($result['status_code'])->toBe('wrong_canteen')
        ->and($result['can_confirm_check_in'])->toBeFalse()
        ->and($result['message'])->toContain('Kantin Berkah')
        ->and($result['message'])->toContain('Kantin Puputan');
});

test('a tampered or unknown code is reported as invalid and audited', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);
    $payload = verifyCanteenPayload($reservation);
    $tampered = substr($payload, 0, -1).($payload[strlen($payload) - 1] === '0' ? '1' : '0');

    $tamperedResult = verifyCanteenAction()->execute($tampered, $scenario['canteen']);
    $unknownResult = verifyCanteenAction()->execute('bukan-qr', $scenario['canteen']);

    expect($tamperedResult['status_code'])->toBe('invalid_token')
        ->and($tamperedResult['reservation_id'])->toBeNull()
        ->and($unknownResult['status_code'])->toBe('invalid_token')
        ->and(AuditLog::query()->where('action', 'canteen.verify.failed')->count())->toBe(2);
});

test('manual reservation codes are accepted case-insensitively', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);

    $result = verifyCanteenAction()->execute(' '.strtolower((string) $reservation->code).' ', $scenario['canteen']);

    expect($result['status_code'])->toBe('valid_ready_checkin')
        ->and($result['reservation_id'])->toBe($reservation->getKey());
});

test('manual pins resolve only inside the selected canteen and today', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);
    $otherCanteen = Canteen::factory()->create();

    $withoutCanteen = verifyCanteenAction()->execute((string) $reservation->check_in_pin);
    $wrongCanteen = verifyCanteenAction()->execute((string) $reservation->check_in_pin, $otherCanteen);
    $valid = verifyCanteenAction()->execute(strtolower((string) $reservation->check_in_pin), $scenario['canteen']);

    expect($withoutCanteen['status_code'])->toBe('invalid_token')
        ->and($withoutCanteen['message'])->toContain('pilihan kantin')
        ->and($wrongCanteen['status_code'])->toBe('invalid_token')
        ->and($valid['status_code'])->toBe('valid_ready_checkin')
        ->and($valid['reservation_id'])->toBe($reservation->getKey());
});

test('check-in records the verifying staff and method', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();

    $checkedIn = app(CheckInReservationAction::class)
        ->execute($reservation, $staff, null, 'qr_scan');

    expect($checkedIn->status)->toBe(ReservationStatus::CheckedIn)
        ->and($checkedIn->checked_in_by)->toBe($staff->getKey())
        ->and($checkedIn->check_in_method)->toBe('qr_scan')
        ->and($checkedIn->histories()->first()->metadata)->toMatchArray(['check_in_method' => 'qr_scan']);
});

test('an unknown check-in method falls back to self', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:45', 'Asia/Jakarta'));

    $scenario = verifyCanteenScenario();
    $reservation = verifyCanteenReservation($scenario);
    $staff = User::factory()->canteenStaff()->create();

    $checkedIn = app(CheckInReservationAction::class)
        ->execute($reservation, $staff, null, 'teleport');

    expect($checkedIn->check_in_method)->toBe('self');
});

test('the canteen verify rate limiter uses the configured limit', function () {
    config()->set('booking.rate_limits.canteen_verify', 42);

    $callback = RateLimiter::limiter('canteen-verify');

    expect($callback)->toBeCallable();

    $limit = $callback(Request::create('/canteen/scanner/verify', 'POST'));

    expect($limit->maxAttempts)->toBe(42);
});
