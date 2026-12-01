<?php

use App\Services\Booking\BookingSchedule;
use InvalidArgumentException;
use Tests\TestCase;

uses(TestCase::class);

test('local times are combined with the service date in the campus timezone', function () {
    $schedule = BookingSchedule::fromInput('2026-12-10', '10:00', '11:30');

    expect($schedule->serviceDate)->toBe('2026-12-10')
        ->and($schedule->startsAt->toIso8601String())->toBe('2026-12-10T03:00:00+00:00')
        ->and($schedule->endsAt->toIso8601String())->toBe('2026-12-10T04:30:00+00:00');
});

test('iso datetimes keep their own offset and are converted to UTC', function () {
    $schedule = BookingSchedule::fromInput(
        '2026-12-10',
        '2026-12-10T10:00:00+07:00',
        '2026-12-10T11:00:00+07:00',
    );

    expect($schedule->startsAt->toIso8601String())->toBe('2026-12-10T03:00:00+00:00')
        ->and($schedule->endsAt->toIso8601String())->toBe('2026-12-10T04:00:00+00:00');
});

test('an end time before the start time rolls over to the next day', function () {
    $schedule = BookingSchedule::fromInput('2026-12-10', '23:30', '00:30');

    expect($schedule->startsAt->toIso8601String())->toBe('2026-12-10T16:30:00+00:00')
        ->and($schedule->endsAt->toIso8601String())->toBe('2026-12-10T17:30:00+00:00');
});

test('an iso start on another day than the service date is rejected', function () {
    expect(fn () => BookingSchedule::fromInput(
        '2026-12-10',
        '2026-12-11T10:00:00+07:00',
        '2026-12-11T11:00:00+07:00',
    ))->toThrow(InvalidArgumentException::class, 'Tanggal layanan harus sama dengan tanggal waktu mulai.');
});

test('local times are recognised separately from iso datetimes', function () {
    expect(BookingSchedule::isLocalTime('10:00'))->toBeTrue()
        ->and(BookingSchedule::isLocalTime('10:00:00'))->toBeTrue()
        ->and(BookingSchedule::isLocalTime('2026-12-10T10:00:00+07:00'))->toBeFalse();
});
