<?php

use App\Exceptions\BookingConflictException;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Booking\SlotClaimService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('claim rejects a reservation missing canteen table, slot, or service date', function () {
    $reservation = Reservation::factory()->pending()->create([
        'canteen_table_id' => null,
        'time_slot_id' => null,
    ]);

    expect(fn () => app(SlotClaimService::class)->claim($reservation))
        ->toThrow(InvalidArgumentException::class);
});

test('claim converts duplicate unique constraint violation into BookingConflictException', function () {
    $canteen = Canteen::factory()->create();
    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);
    $users = User::factory()->count(2)->create();

    $first = Reservation::factory()->approved()->create([
        'user_id' => $users[0]->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-10',
    ]);
    $second = Reservation::factory()->approved()->create([
        'user_id' => $users[1]->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => '2026-12-10',
    ]);

    $service = app(SlotClaimService::class);
    $service->claim($first);

    expect(fn () => $service->claim($second))
        ->toThrow(BookingConflictException::class);
});

test('isUniqueViolation distinguishes unique violations from foreign key errors', function () {
    $makeQueryException = static function (string $sqlState, string $message): QueryException {
        $pdo = new PDOException($message);
        $ref = new ReflectionProperty(Exception::class, 'code');
        $ref->setValue($pdo, $sqlState);

        return new QueryException('sqlite', 'insert into slot_claims', [], $pdo);
    };

    expect(SlotClaimService::isUniqueViolation($makeQueryException('23000', 'UNIQUE constraint failed: slot_claims')))->toBeTrue()
        ->and(SlotClaimService::isUniqueViolation($makeQueryException('23000', 'Duplicate entry for key uq_active_table_slot')))->toBeTrue()
        ->and(SlotClaimService::isUniqueViolation($makeQueryException('23000', 'Integrity constraint violation on slot_claims')))->toBeTrue()
        ->and(SlotClaimService::isUniqueViolation($makeQueryException('23000', 'FOREIGN KEY constraint failed')))->toBeFalse();
});

test('isConcurrencyViolation detects deadlock and lock wait errors only', function () {
    $makeQueryException = static function (string $message): QueryException {
        return new QueryException('mysql', 'update reservations', [], new PDOException($message));
    };

    expect(SlotClaimService::isConcurrencyViolation($makeQueryException('Deadlock found when trying to get lock')))->toBeTrue()
        ->and(SlotClaimService::isConcurrencyViolation($makeQueryException('SQLSTATE[HY000]: database is locked')))->toBeTrue()
        ->and(SlotClaimService::isConcurrencyViolation($makeQueryException('Lock wait timeout exceeded')))->toBeTrue()
        ->and(SlotClaimService::isConcurrencyViolation($makeQueryException('Serialization failure')))->toBeTrue()
        ->and(SlotClaimService::isConcurrencyViolation($makeQueryException('Column cannot be null')))->toBeFalse();
});
