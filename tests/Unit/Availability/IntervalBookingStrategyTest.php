<?php

use App\Models\User;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\RuleResolver;
use App\Services\Availability\Strategies\IntervalBookingStrategy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->strategy = app(IntervalBookingStrategy::class);
});

test('a valid room interval is available', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeTrue()
        ->and($this->strategy->explainUnavailable($context))->toBeNull();
});

test('holding reservations block an overlapping interval', function () {
    ensureAvailabilityReservationTables();

    seedAvailabilityReservation([
        'facility_id' => $this->facility->id,
        'status' => 'pending',
        'starts_at' => availabilityUtc('2026-12-02 10:30'),
        'ends_at' => availabilityUtc('2026-12-02 11:30'),
    ]);

    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('reservasi lain');
});

test('terminal reservations do not block a slot', function () {
    ensureAvailabilityReservationTables();

    foreach (['cancelled', 'rejected', 'no_show', 'expired'] as $status) {
        seedAvailabilityReservation([
            'facility_id' => $this->facility->id,
            'status' => $status,
            'starts_at' => availabilityUtc('2026-12-02 10:00'),
            'ends_at' => availabilityUtc('2026-12-02 11:00'),
        ]);
    }

    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00');

    expect($this->strategy->isAvailable($context))->toBeTrue();
});

test('the buffer is applied before and after an existing reservation', function () {
    ensureAvailabilityReservationTables();

    seedAvailabilityReservation([
        'facility_id' => $this->facility->id,
        'status' => 'approved',
        'starts_at' => availabilityUtc('2026-12-02 10:00'),
        'ends_at' => availabilityUtc('2026-12-02 11:00'),
    ]);

    $tooClose = availabilityContextForFacility($this->facility, '2026-12-02', '11:10', '12:10');
    $outsideBuffer = availabilityContextForFacility($this->facility, '2026-12-02', '11:20', '12:20');

    expect($this->strategy->isAvailable($tooClose))->toBeFalse()
        ->and($this->strategy->isAvailable($outsideBuffer))->toBeTrue();
});

test('bookings outside operating hours are rejected', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '06:00', '07:00');

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('jam operasional');
});

test('operating hours may cross midnight', function () {
    $this->facility->operatingHours()
        ->where('day_of_week', 3)
        ->update(['opens_at' => '20:00:00', 'closes_at' => '02:00:00']);
    $this->facility->unsetRelation('operatingHours');

    $insideOvernight = availabilityContextForFacility($this->facility, '2026-12-03', '01:00', '01:30');
    $afterClose = availabilityContextForFacility($this->facility, '2026-12-03', '03:00', '03:30');

    expect($this->strategy->isAvailable($insideOvernight))->toBeTrue()
        ->and($this->strategy->isAvailable($afterClose))->toBeFalse();
});

test('blackout periods reject a booking', function () {
    $this->facility->blackouts()->create([
        'title' => 'Perawatan panggung',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $context = availabilityContextForFacility($this->facility, '2026-12-02', '13:00', '14:00');

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('blackout');
});

test('duration limits are enforced', function () {
    $tooShort = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '10:20');
    $tooLong = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '15:00');

    expect($this->strategy->isAvailable($tooShort))->toBeFalse()
        ->and($this->strategy->explainUnavailable($tooShort))->toContain('Durasi minimal')
        ->and($this->strategy->isAvailable($tooLong))->toBeFalse()
        ->and($this->strategy->explainUnavailable($tooLong))->toContain('Durasi maksimal');
});

test('participants may not exceed facility capacity', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00', 21);

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('kapasitas fasilitas (20 orang)');
});

test('participants below 20 percent of capacity are rejected', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00', 3);

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))
        ->toContain('Jumlah peserta minimal 4 orang (20% dari kapasitas fasilitas 20 orang).');
});

test('participants exactly at 20 percent of capacity are accepted', function () {
    $context = availabilityContextForFacility($this->facility, '2026-12-02', '10:00', '11:00', 4);

    expect($this->strategy->isAvailable($context))->toBeTrue()
        ->and($this->strategy->explainUnavailable($context))->toBeNull();
});

test('the 20 percent minimum rounds up for capacities that do not divide by five', function () {
    $facility = makeAvailabilityFacility(['capacity' => 22]);

    $below = availabilityContextForFacility($facility, '2026-12-02', '10:00', '11:00', 4);
    $atMinimum = availabilityContextForFacility($facility, '2026-12-02', '10:00', '11:00', 5);

    expect($this->strategy->isAvailable($below))->toBeFalse()
        ->and($this->strategy->explainUnavailable($below))
        ->toContain('Jumlah peserta minimal 5 orang (20% dari kapasitas fasilitas 22 orang).')
        ->and($this->strategy->isAvailable($atMinimum))->toBeTrue();
});

test('minimum notice and maximum advance are enforced', function () {
    $tooSoon = availabilityContextForFacility($this->facility, '2026-12-01', '09:00', '10:00');
    $tooFar = availabilityContextForFacility($this->facility, '2026-12-20', '10:00', '11:00');

    expect($this->strategy->isAvailable($tooSoon))->toBeFalse()
        ->and($this->strategy->explainUnavailable($tooSoon))->toContain('minimal 2 jam')
        ->and($this->strategy->isAvailable($tooFar))->toBeFalse()
        ->and($this->strategy->explainUnavailable($tooFar))->toContain('maksimal 14 hari');
});

test('the weekly quota counts only active reservations', function () {
    ensureAvailabilityReservationTables();

    $user = User::factory()->create();

    for ($i = 0; $i < 3; $i++) {
        seedAvailabilityReservation([
            'user_id' => $user->id,
            'facility_id' => $this->facility->id,
            'status' => 'approved',
            'starts_at' => availabilityUtc('2026-12-0'.($i + 1).' 09:00'),
            'ends_at' => availabilityUtc('2026-12-0'.($i + 1).' 10:00'),
        ]);
    }

    $rules = app(RuleResolver::class)->forFacility($this->facility);
    $context = AvailabilityContext::make(
        'interval',
        $this->facility,
        '2026-12-04',
        $rules,
        5,
        $user,
    );
    $context = $context->withSchedule($context->atLocalTime('10:00'), $context->atLocalTime('11:00'));

    expect($this->strategy->isAvailable($context))->toBeFalse()
        ->and($this->strategy->explainUnavailable($context))->toContain('Kuota reservasi mingguan');

    DB::table('reservations')->where('user_id', $user->id)->update(['status' => 'cancelled']);

    expect($this->strategy->isAvailable($context))->toBeTrue();
});

test('the availability grid explains why a slot is unavailable', function () {
    $this->facility->blackouts()->create([
        'title' => 'Perawatan panggung',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 14:00', 'Asia/Jakarta')->utc(),
    ]);

    $rules = app(RuleResolver::class)->forFacility($this->facility);
    $context = AvailabilityContext::make('interval', $this->facility, '2026-12-02', $rules, 5);

    $slots = collect($this->strategy->availability($context));

    expect($slots)->not->toBeEmpty()
        ->and($slots->firstWhere('local_start', '09:00')['available'])->toBeTrue()
        ->and($slots->firstWhere('local_start', '12:30')['available'])->toBeFalse()
        ->and($slots->firstWhere('local_start', '12:30')['reason'])->toContain('blackout')
        ->and($slots->last()['local_end'])->toBe('21:00');
});

test('the availability grid is built from 30 minute blocks regardless of the minimum booking duration', function () {
    $facility = makeAvailabilityFacility(['min_duration_minutes' => 60]);

    $rules = app(RuleResolver::class)->forFacility($facility);
    $context = AvailabilityContext::make('interval', $facility, '2026-12-02', $rules, 5);

    $slots = collect($this->strategy->availability($context));

    expect($slots->firstWhere('local_start', '09:00')['local_end'])->toBe('09:30')
        ->and($slots->firstWhere('local_start', '09:00')['available'])->toBeTrue()
        ->and($slots->last()['local_end'])->toBe('21:00');

    // Batas durasi tetap berlaku untuk booking yang diajukan secara utuh.
    $tooShort = availabilityContextForFacility($facility, '2026-12-02', '10:00', '10:30');

    expect($this->strategy->isAvailable($tooShort))->toBeFalse()
        ->and($this->strategy->explainUnavailable($tooShort))->toContain('Durasi minimal');
});
