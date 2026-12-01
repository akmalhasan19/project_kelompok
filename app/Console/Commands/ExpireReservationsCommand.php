<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Kedaluwarsakan reservasi `draft` dan `pending` yang melewati `expires_at` (BR-20).
 *
 * Idempotent dan aman terhadap race condition dengan approval (EC-07)
 * karena setiap baris dikunci ulang dengan `lockForUpdate()`.
 */
class ExpireReservationsCommand extends Command
{
    protected $signature = 'reservations:expire';

    protected $description = 'Kedaluwarsakan reservasi draft dan pending yang melewati batas waktu (expires_at)';

    public function handle(StateTransitionService $transitions): int
    {
        $nowUtc = CarbonImmutable::now('UTC');

        $ids = Reservation::query()
            ->whereIn('status', [ReservationStatus::Draft, ReservationStatus::Pending])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $nowUtc->toDateTimeString())
            ->pluck('id');

        $expiredCount = 0;

        foreach ($ids as $id) {
            $changed = DB::transaction(static function () use ($id, $nowUtc, $transitions): bool {
                /** @var Reservation|null $reservation */
                $reservation = Reservation::query()
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (! $reservation instanceof Reservation) {
                    return false;
                }

                if (! in_array($reservation->status, [ReservationStatus::Draft, ReservationStatus::Pending], true)) {
                    return false;
                }

                if ($reservation->expires_at === null || $reservation->expires_at->greaterThan($nowUtc)) {
                    return false;
                }

                $transitions->apply(
                    $reservation,
                    ReservationStatus::Expired,
                    null,
                    'Reservasi kedaluwarsa melewati batas waktu persetujuan.',
                    ['triggered_by' => 'scheduler:expire'],
                );

                return true;
            });

            if ($changed) {
                $expiredCount++;
            }
        }

        $this->info("Reservasi kedaluwarsa diproses: {$expiredCount}");

        return self::SUCCESS;
    }
}
