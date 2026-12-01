<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Selesaikan reservasi `checked_in` yang waktu berakhirnya (`ends_at`) telah lewat.
 */
class CompleteReservationsCommand extends Command
{
    protected $signature = 'reservations:complete';

    protected $description = 'Ubah status reservasi checked_in yang waktu selesainya sudah lewat menjadi completed';

    public function handle(StateTransitionService $transitions): int
    {
        $nowUtc = CarbonImmutable::now('UTC');

        $ids = Reservation::query()
            ->where('status', ReservationStatus::CheckedIn)
            ->where('ends_at', '<=', $nowUtc->toDateTimeString())
            ->pluck('id');

        $completedCount = 0;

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

                if ($reservation->status !== ReservationStatus::CheckedIn) {
                    return false;
                }

                if ($reservation->ends_at === null || $reservation->ends_at->greaterThan($nowUtc)) {
                    return false;
                }

                $transitions->apply(
                    $reservation,
                    ReservationStatus::Completed,
                    null,
                    'Waktu penggunaan reservasi telah selesai.',
                    ['triggered_by' => 'scheduler:complete'],
                );

                return true;
            });

            if ($changed) {
                $completedCount++;
            }
        }

        $this->info("Reservasi selesai diproses: {$completedCount}");

        return self::SUCCESS;
    }
}
