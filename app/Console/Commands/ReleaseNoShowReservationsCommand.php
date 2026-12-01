<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tandai reservasi `approved` yang tidak check-in melewati grace period sebagai `no_show` (BR-08).
 *
 * Melepas `slot_claims` dan menulis audit melalui StateTransitionService.
 * Aman terhadap race dengan check-in (EC-14) berkat `lockForUpdate()`.
 */
class ReleaseNoShowReservationsCommand extends Command
{
    private const DEFAULT_GRACE_MINUTES = 15;

    protected $signature = 'reservations:release-no-show {--grace=15 : Grace period default dalam menit untuk ruangan}';

    protected $description = 'Tandai reservasi approved yang melewati grace period tanpa check-in sebagai no_show';

    public function handle(StateTransitionService $transitions): int
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $defaultGrace = max(0, (int) $this->option('grace') ?: self::DEFAULT_GRACE_MINUTES);

        $candidates = Reservation::query()
            ->where('status', ReservationStatus::Approved)
            ->whereNull('checked_in_at')
            ->where('starts_at', '<=', $nowUtc->toDateTimeString())
            ->with('canteenTable.canteen:id,no_show_grace_minutes')
            ->get(['id', 'canteen_table_id', 'starts_at']);

        $releasedCount = 0;

        foreach ($candidates as $candidate) {
            $graceMinutes = $candidate->canteenTable !== null
                ? (int) ($candidate->canteenTable->canteen->no_show_grace_minutes ?? $defaultGrace)
                : $defaultGrace;

            if ($candidate->starts_at === null || $candidate->starts_at->addMinutes($graceMinutes)->greaterThan($nowUtc)) {
                continue;
            }

            $changed = DB::transaction(static function () use ($candidate, $graceMinutes, $nowUtc, $transitions): bool {
                /** @var Reservation|null $reservation */
                $reservation = Reservation::query()
                    ->whereKey($candidate->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $reservation instanceof Reservation) {
                    return false;
                }

                if ($reservation->status !== ReservationStatus::Approved || $reservation->checked_in_at !== null) {
                    return false;
                }

                if ($reservation->starts_at === null || $reservation->starts_at->addMinutes($graceMinutes)->greaterThan($nowUtc)) {
                    return false;
                }

                $transitions->apply(
                    $reservation,
                    ReservationStatus::NoShow,
                    null,
                    sprintf('Tidak check-in melewati grace period (%d menit).', $graceMinutes),
                    [
                        'triggered_by' => 'scheduler:no_show',
                        'grace_minutes' => $graceMinutes,
                    ],
                );

                return true;
            });

            if ($changed) {
                $releasedCount++;
            }
        }

        $this->info("Reservasi no-show dilepas: {$releasedCount}");

        return self::SUCCESS;
    }
}
