<?php

/**
 * Satu percobaan booking untuk test concurrency berbasis proses.
 *
 * Dipanggil oleh tests/Concurrency/ReservationConcurrencyTest.php dengan
 * payload JSON berisi user, facility, dan data booking.
 */

use App\Actions\Booking\CreateIntervalReservationAction;
use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Exceptions\BookingConflictException;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$payload = json_decode((string) ($argv[1] ?? '{}'), true, flags: JSON_THROW_ON_ERROR);

try {
    $user = User::query()->findOrFail($payload['user_id']);

    if (($payload['resource_type'] ?? 'interval') === 'table_slot') {
        /** @var CanteenTable $table */
        $table = CanteenTable::query()->findOrFail($payload['table_id']);
        /** @var TimeSlot $slot */
        $slot = TimeSlot::query()->findOrFail($payload['slot_id']);

        $reservation = $app->make(CreateTableSlotReservationAction::class)
            ->execute($user, $table, $slot, $payload['data']);
    } else {
        /** @var Facility $facility */
        $facility = Facility::query()->findOrFail($payload['facility_id']);

        $reservation = $app->make(CreateIntervalReservationAction::class)
            ->execute($user, $facility, $payload['data']);
    }

    echo json_encode(['result' => 'created', 'code' => $reservation->code], JSON_THROW_ON_ERROR);
} catch (BookingConflictException $exception) {
    echo json_encode([
        'result' => 'conflict',
        'reason' => $exception->conflictCode(),
        'message' => $exception->getMessage(),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    echo json_encode([
        'result' => 'error',
        'message' => $exception->getMessage(),
    ], JSON_THROW_ON_ERROR);
}
