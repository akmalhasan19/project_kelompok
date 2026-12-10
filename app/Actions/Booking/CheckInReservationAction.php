<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Events\ReservationCheckedIn;
use App\Exceptions\BookingConflictException;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Check-in reservasi sekali dalam window operasional (BR-18 & EC-13).
 *
 * Window check-in: mulai − 30 menit hingga mulai + grace period (default 15 menit,
 * atau `no_show_grace_minutes` dari kantin terkait).
 * Request kedua untuk reservasi yang sudah check-in selalu ditolak dengan HTTP 409.
 */
class CheckInReservationAction
{
    public const EARLY_WINDOW_MINUTES = 30;

    public const DEFAULT_GRACE_MINUTES = 15;

    public function __construct(
        private readonly StateTransitionService $transitions,
    ) {}

    /**
     * Periksa apakah reservasi dapat di-check-in pada waktu ini.
     *
     * @return array{allowed: bool, reason: string|null, grace_minutes: int}
     */
    public function canCheckIn(Reservation $reservation, ?CarbonInterface $now = null): array
    {
        $reservation->loadMissing('canteenTable.canteen:id,no_show_grace_minutes');

        $graceMinutes = $reservation->canteenTable !== null
            ? (int) ($reservation->canteenTable->canteen->no_show_grace_minutes ?? self::DEFAULT_GRACE_MINUTES)
            : self::DEFAULT_GRACE_MINUTES;

        if ($reservation->status === ReservationStatus::CheckedIn || $reservation->checked_in_at !== null) {
            return [
                'allowed' => false,
                'reason' => 'Reservasi ini sudah melakukan check-in sebelumnya.',
                'grace_minutes' => $graceMinutes,
            ];
        }

        if ($reservation->status !== ReservationStatus::Approved) {
            return [
                'allowed' => false,
                'reason' => 'Check-in hanya dapat dilakukan pada reservasi berstatus Disetujui.',
                'grace_minutes' => $graceMinutes,
            ];
        }

        if ($reservation->starts_at === null) {
            return [
                'allowed' => false,
                'reason' => 'Jadwal mulai reservasi tidak tersedia.',
                'grace_minutes' => $graceMinutes,
            ];
        }

        $nowUtc = ($now ? CarbonImmutable::instance($now) : CarbonImmutable::now('UTC'))->utc();
        $startsUtc = $reservation->starts_at->utc();
        $windowStart = $startsUtc->subMinutes(self::EARLY_WINDOW_MINUTES);
        $windowEnd = $startsUtc->addMinutes($graceMinutes);

        if ($nowUtc->lessThan($windowStart)) {
            return [
                'allowed' => false,
                'reason' => sprintf(
                    'Window check-in belum dibuka (dibuka %d menit sebelum jadwal mulai).',
                    self::EARLY_WINDOW_MINUTES,
                ),
                'grace_minutes' => $graceMinutes,
            ];
        }

        if ($nowUtc->greaterThan($windowEnd)) {
            return [
                'allowed' => false,
                'reason' => sprintf(
                    'Window check-in telah berakhir (%d menit setelah jadwal mulai).',
                    $graceMinutes,
                ),
                'grace_minutes' => $graceMinutes,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'grace_minutes' => $graceMinutes,
        ];
    }

    /**
     * Lakukan check-in dalam transaksi dengan lock baris reservasi.
     *
     * `$method` mencatat kanal verifikasi (`qr_scan`, `manual_code`, `kiosk`,
     * atau `self` untuk check-in mandiri reservasi ruangan).
     */
    public function execute(
        Reservation $reservation,
        User $actor,
        ?CarbonInterface $now = null,
        string $method = 'self',
    ): Reservation {
        $method = in_array($method, ['self', 'qr_scan', 'manual_code', 'kiosk'], true) ? $method : 'self';

        return DB::transaction(function () use ($reservation, $actor, $now, $method): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $check = $this->canCheckIn($current, $now);

            if (! $check['allowed']) {
                throw BookingConflictException::forReason(
                    $check['reason'] ?? 'Check-in tidak dapat dilakukan saat ini.',
                );
            }

            $checkedIn = $this->transitions->apply(
                $current,
                ReservationStatus::CheckedIn,
                $actor,
                'Check-in berhasil.',
                [
                    'grace_minutes' => $check['grace_minutes'],
                    'check_in_method' => $method,
                ],
            );

            DB::afterCommit(static function () use ($checkedIn, $actor): void {
                ReservationCheckedIn::dispatch($checkedIn, $actor);
            });

            return $checkedIn;
        });
    }
}
