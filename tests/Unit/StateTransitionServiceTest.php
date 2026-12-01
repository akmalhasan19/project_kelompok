<?php

use App\Enums\ReservationStatus;
use App\Exceptions\ReservationTransitionException;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\SlotClaimService;
use App\Services\Booking\StateTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Reservasi pada status tertentu memakai state factory yang sesuai.
 */
function reservationInState(string $state): Reservation
{
    $factory = Reservation::factory();

    $factory = match ($state) {
        'draft' => $factory->draft(),
        'pending' => $factory->pending(),
        'approved' => $factory->approved(),
        'checked_in' => $factory->checkedIn(),
        'completed' => $factory->completed(),
        'rejected' => $factory->rejected(),
        'cancelled' => $factory->cancelled(),
        'expired' => $factory->expired(),
        'no_show' => $factory->noShow(),
        default => $factory,
    };

    return $factory->create();
}

test('valid transitions follow the state machine', function (string $from, string $to) {
    $reservation = reservationInState($from);
    $actor = User::factory()->create();

    $updated = app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::from($to), $actor, 'Alasan uji.');

    expect($updated->status)->toBe(ReservationStatus::from($to))
        ->and($updated->histories()->count())->toBe(1)
        ->and($updated->histories()->first()->from_status)->toBe($from)
        ->and($updated->histories()->first()->to_status)->toBe($to)
        ->and($updated->histories()->first()->changed_by)->toBe($actor->id)
        ->and(AuditLog::query()->where('auditable_id', $reservation->id)->count())->toBe(1);
})->with([
    ['draft', 'pending'],
    ['draft', 'approved'],
    ['draft', 'cancelled'],
    ['pending', 'approved'],
    ['pending', 'rejected'],
    ['pending', 'cancelled'],
    ['pending', 'expired'],
    ['approved', 'checked_in'],
    ['approved', 'cancelled'],
    ['approved', 'no_show'],
    ['approved', 'expired'],
    ['checked_in', 'completed'],
    ['checked_in', 'cancelled'],
]);

test('invalid transitions are rejected without writing history', function (string $from, string $to) {
    $reservation = reservationInState($from);

    expect(fn () => app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::from($to)))
        ->toThrow(ReservationTransitionException::class);

    expect($reservation->refresh()->status->value)->toBe($from)
        ->and($reservation->histories()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    ['draft', 'completed'],
    ['pending', 'checked_in'],
    ['pending', 'completed'],
    ['approved', 'completed'],
    ['completed', 'cancelled'],
    ['cancelled', 'pending'],
    ['rejected', 'approved'],
]);

test('transitioning to the same status is rejected', function () {
    $reservation = reservationInState('pending');

    expect(fn () => app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::Pending))
        ->toThrow(ReservationTransitionException::class);
});

test('approval records actor and timestamp', function () {
    $reservation = reservationInState('pending');
    $manager = User::factory()->manager()->create();

    $updated = app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::Approved, $manager, 'Disetujui manager.');

    expect($updated->approved_at)->not->toBeNull()
        ->and($updated->approved_by)->toBe($manager->id);
});

test('cancellation stores the reason on reservation and history', function () {
    $reservation = reservationInState('pending');

    $updated = app(StateTransitionService::class)
        ->transition($reservation, ReservationStatus::Cancelled, $reservation->user, 'Kelas dipindahkan.');

    expect($updated->cancelled_at)->not->toBeNull()
        ->and($updated->cancellation_reason)->toBe('Kelas dipindahkan.')
        ->and($updated->histories()->first()->reason)->toBe('Kelas dipindahkan.');
});

test('releasing transitions delete the slot claim', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    $reservation = Reservation::factory()->approved()->create([
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-02',
    ]);

    app(SlotClaimService::class)->claim($reservation);
    expect(SlotClaim::query()->count())->toBe(1);

    app(StateTransitionService::class)
        ->transition($reservation->refresh(), ReservationStatus::Cancelled, null, 'Batal.');

    expect(SlotClaim::query()->count())->toBe(0);
});

test('recording creation writes history and audit', function () {
    $reservation = Reservation::factory()->pending()->create();
    $actor = $reservation->user;

    app(StateTransitionService::class)->recordCreation($reservation, $actor, ['resource_type' => 'interval']);

    $history = $reservation->histories()->first();

    expect($history->from_status)->toBeNull()
        ->and($history->to_status)->toBe('pending')
        ->and($history->metadata)->toMatchArray(['resource_type' => 'interval'])
        ->and(AuditLog::query()->where('action', 'reservation.pending')->count())->toBe(1);
});
