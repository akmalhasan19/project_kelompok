<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Kirim pengingat H-1 hari dan H-4 jam untuk reservasi `approved`.
 *
 * Horizon dinilai dengan semantik "due" (§6.1 design): pengingat terkirim saat
 * sisa waktu sudah memasuki horizon, horizon itu belum dilewati, dan approval
 * terjadi sebelum batas horizon. Idempotensi dijaga `event_key` di NotificationService.
 */
class SendReservationRemindersCommand extends Command
{
    private const HORIZON_1D_MINUTES = 1440;

    private const HORIZON_4H_MINUTES = 240;

    protected $signature = 'reservations:send-reminders';

    protected $description = 'Kirim pengingat H-1 hari dan H-4 jam untuk reservasi approved';

    public function handle(NotificationService $notifications): int
    {
        $nowUtc = CarbonImmutable::now('UTC');

        $candidates = Reservation::query()
            ->where('status', ReservationStatus::Approved)
            ->whereNotNull('starts_at')
            ->where('starts_at', '>', $nowUtc->toDateTimeString())
            ->where('starts_at', '<=', $nowUtc->addMinutes(self::HORIZON_1D_MINUTES)->toDateTimeString())
            ->orderBy('starts_at')
            ->with([
                'user',
                'facility:id,name,building_id',
                'facility.building:id,name',
                'canteenTable:id,canteen_id,code',
                'canteenTable.canteen:id,name,location',
            ])
            ->get();

        $sentCount = 0;

        foreach ($candidates as $reservation) {
            $startsAt = $reservation->starts_at;

            if ($startsAt === null) {
                continue;
            }

            $remainingMinutes = (int) $nowUtc->diffInMinutes($startsAt);

            foreach (['1d', '4h'] as $horizon) {
                if (! $this->isDue($horizon, $remainingMinutes, $reservation->approved_at, $startsAt)) {
                    continue;
                }

                $notification = $notifications->notifyReminder($reservation, $horizon);

                if ($notification->wasRecentlyCreated) {
                    $sentCount++;
                }
            }
        }

        $this->info("Pengingat terkirim: {$sentCount}");

        return self::SUCCESS;
    }

    /**
     * Tentukan apakah satu horizon sudah due untuk reservasi ini (§6.1 design).
     */
    private function isDue(
        string $horizon,
        int $remainingMinutes,
        ?CarbonImmutable $approvedAt,
        CarbonImmutable $startsAt,
    ): bool {
        if ($approvedAt === null) {
            return false;
        }

        if ($horizon === '1d') {
            return $remainingMinutes <= self::HORIZON_1D_MINUTES
                && $remainingMinutes > self::HORIZON_4H_MINUTES
                && $approvedAt->lessThanOrEqualTo($startsAt->subMinutes(self::HORIZON_1D_MINUTES));
        }

        return $remainingMinutes <= self::HORIZON_4H_MINUTES
            && $remainingMinutes > 0
            && $approvedAt->lessThanOrEqualTo($startsAt->subMinutes(self::HORIZON_4H_MINUTES));
    }
}
