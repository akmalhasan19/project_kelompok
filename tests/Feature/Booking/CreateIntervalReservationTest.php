<?php

use App\Actions\Booking\CreateIntervalReservationAction;
use App\Enums\ReservationStatus;
use App\Events\ReservationCreated;
use App\Exceptions\BookingConflictException;
use App\Models\AuditLog;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->user = User::factory()->create();
    $this->action = app(CreateIntervalReservationAction::class);

    $this->payload = [
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
        'purpose' => 'Rapat organisasi',
        'contact_phone' => '081234567890',
    ];
});

test('a room booking is created as pending with hold and audit trail', function () {
    Event::fake([ReservationCreated::class]);

    $reservation = $this->action->execute($this->user, $this->facility, $this->payload);

    expect($reservation->status)->toBe(ReservationStatus::Pending)
        ->and($reservation->code)->toStartWith('RSV-')
        ->and($reservation->expires_at)->not->toBeNull()
        ->and($reservation->expires_at->diffInHours(now(), true))->toBeLessThanOrEqual(24)
        ->and($reservation->user_id)->toBe($this->user->id)
        ->and($reservation->facility_id)->toBe($this->facility->id)
        ->and($reservation->histories()->count())->toBe(1)
        ->and(AuditLog::query()->where('auditable_id', $reservation->id)->count())->toBe(1);

    Event::assertDispatched(ReservationCreated::class);
});

test('booking is auto approved when the facility does not require approval', function () {
    $facility = makeAvailabilityFacility(['requires_approval' => false]);

    $reservation = $this->action->execute($this->user, $facility, $this->payload);

    expect($reservation->status)->toBe(ReservationStatus::Approved)
        ->and($reservation->approved_at)->not->toBeNull()
        ->and($reservation->expires_at)->toBeNull();
});

test('an overlapping interval is rejected', function () {
    Reservation::factory()->pending()->create([
        'facility_id' => $this->facility->id,
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta'),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta'),
    ]);

    expect(fn () => $this->action->execute($this->user, $this->facility, [
        ...$this->payload,
        'starts_at' => '10:30',
        'ends_at' => '11:30',
    ]))->toThrow(BookingConflictException::class, 'Slot sudah dipakai reservasi lain');
});

test('the weekly quota for the user is enforced', function () {
    foreach (['2026-12-01 08:00', '2026-12-01 13:00', '2026-12-02 08:00'] as $start) {
        Reservation::factory()->approved()->create([
            'user_id' => $this->user->id,
            'facility_id' => $this->facility->id,
            'starts_at' => Carbon\Carbon::parse($start, 'Asia/Jakarta'),
            'ends_at' => Carbon\Carbon::parse($start, 'Asia/Jakarta')->addHour(),
        ]);
    }

    expect(fn () => $this->action->execute($this->user, $this->facility, $this->payload))
        ->toThrow(BookingConflictException::class, 'Kuota reservasi mingguan');
});

test('participants may not exceed the facility capacity', function () {
    expect(fn () => $this->action->execute($this->user, $this->facility, [
        ...$this->payload,
        'participant_count' => 21,
    ]))->toThrow(BookingConflictException::class, 'kapasitas fasilitas');
});

test('participants below 20 percent of the facility capacity are rejected', function () {
    // Facility berkapasitas 20 orang: minimal peserta adalah 4 orang (20%).
    expect(fn () => $this->action->execute($this->user, $this->facility, [
        ...$this->payload,
        'participant_count' => 3,
    ]))->toThrow(
        BookingConflictException::class,
        'Jumlah peserta minimal 4 orang (20% dari kapasitas fasilitas 20 orang).',
    );

    expect(Reservation::query()->count())->toBe(0);
});

test('a failed booking leaves no reservation, history, or audit rows', function () {
    expect(fn () => $this->action->execute($this->user, $this->facility, [
        ...$this->payload,
        'starts_at' => '06:00',
        'ends_at' => '07:00',
    ]))->toThrow(BookingConflictException::class);

    expect(Reservation::query()->count())->toBe(0)
        ->and(ReservationStatusHistory::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('minimum notice is enforced', function () {
    expect(fn () => $this->action->execute($this->user, $this->facility, [
        ...$this->payload,
        'service_date' => '2026-12-01',
        'starts_at' => '09:00',
        'ends_at' => '10:00',
    ]))->toThrow(BookingConflictException::class, 'minimal 2 jam');
});

test('a booking that crosses midnight is stored with a valid utc interval', function () {
    $this->facility->operatingHours()
        ->where('day_of_week', 3)
        ->update(['opens_at' => '20:00:00', 'closes_at' => '02:00:00']);
    $this->facility->unsetRelation('operatingHours');

    $reservation = $this->action->execute($this->user, $this->facility, [
        ...$this->payload,
        'service_date' => '2026-12-02',
        'starts_at' => '23:30',
        'ends_at' => '00:30',
    ]);

    expect($reservation->starts_at->toIso8601String())->toBe('2026-12-02T16:30:00+00:00')
        ->and($reservation->ends_at->toIso8601String())->toBe('2026-12-02T17:30:00+00:00')
        ->and($reservation->ends_at->greaterThan($reservation->starts_at))->toBeTrue();
});

test('a reservation cannot hold two resource types at once', function () {
    expect(fn () => Reservation::query()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'canteen_table_id' => CanteenTable::factory()->create()->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta'),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta'),
        'status' => ReservationStatus::Pending,
    ]))->toThrow(InvalidArgumentException::class, 'tepat satu resource');
});

test('a reservation cannot hold no resource type at all', function () {
    expect(fn () => Reservation::query()->create([
        'user_id' => $this->user->id,
        'facility_id' => null,
        'canteen_table_id' => null,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta'),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta'),
        'status' => ReservationStatus::Pending,
    ]))->toThrow(InvalidArgumentException::class, 'tepat satu resource');
});

test('a reservation cannot have an inverted interval', function () {
    expect(fn () => Reservation::query()->create([
        'user_id' => $this->user->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta'),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta'),
        'status' => ReservationStatus::Pending,
    ]))->toThrow(InvalidArgumentException::class, 'harus setelah waktu mulai');
});
