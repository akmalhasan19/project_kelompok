<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Events\ReservationCancelled;
use App\Exceptions\BookingConflictException;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Pembatalan reservasi dalam satu transaksi dengan pemeriksaan status dan cutoff.
 *
 * Aturan BR-07 & EC-06:
 * - User biasa hanya dapat membatalkan sebelum check-in dan minimal 2 jam
 *   sebelum waktu mulai (`starts_at`).
 * - Admin dapat melakukan force-cancel termasuk setelah check-in atau
 *   melewati batas cutoff, tetap wajib menyertakan alasan dan tercatat di audit.
 */
class CancelReservationAction
{
    public const CUTOFF_HOURS = 2;

    public function __construct(
        private readonly StateTransitionService $transitions,
    ) {}

    /**
     * Periksa apakah aktor boleh membatalkan reservasi pada saat ini.
     *
     * @return array{allowed: bool, is_force_cancel: bool, reason: string|null}
     */
    public function canCancel(
        Reservation $reservation,
        User $actor,
        ?CarbonInterface $now = null,
    ): array {
        if ($reservation->status->isTerminal()) {
            return [
                'allowed' => false,
                'is_force_cancel' => false,
                'reason' => 'Reservasi dengan status '.$reservation->status->label().' tidak dapat dibatalkan.',
            ];
        }

        $isAdmin = $actor->hasRole('Admin');

        if ($reservation->status === ReservationStatus::CheckedIn) {
            if ($isAdmin) {
                return [
                    'allowed' => true,
                    'is_force_cancel' => true,
                    'reason' => null,
                ];
            }

            return [
                'allowed' => false,
                'is_force_cancel' => false,
                'reason' => 'Reservasi yang sudah check-in tidak dapat dibatalkan. Hubungi admin bila diperlukan.',
            ];
        }

        $nowUtc = ($now ? CarbonImmutable::instance($now) : CarbonImmutable::now('UTC'))->utc();
        $startsAt = $reservation->starts_at;

        if (! $isAdmin && $startsAt !== null) {
            $cutoffAt = $startsAt->subHours(self::CUTOFF_HOURS);

            if ($nowUtc->greaterThan($cutoffAt)) {
                return [
                    'allowed' => false,
                    'is_force_cancel' => false,
                    'reason' => sprintf(
                        'Batas pembatalan (%d jam sebelum waktu mulai) telah terlewati.',
                        self::CUTOFF_HOURS,
                    ),
                ];
            }
        }

        return [
            'allowed' => true,
            'is_force_cancel' => false,
            'reason' => null,
        ];
    }

    /**
     * Jalankan pembatalan reservasi secara transaksional.
     */
    public function execute(
        Reservation $reservation,
        User $actor,
        string $reason,
        ?CarbonInterface $now = null,
    ): Reservation {
        $trimmedReason = trim($reason);

        return DB::transaction(function () use ($reservation, $actor, $trimmedReason, $now): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $check = $this->canCancel($current, $actor, $now);

            if (! $check['allowed']) {
                throw BookingConflictException::forReason(
                    $check['reason'] ?? 'Reservasi tidak dapat dibatalkan.',
                );
            }

            $metadata = $check['is_force_cancel'] ? ['force_cancel' => true] : [];

            $cancelled = $this->transitions->apply(
                $current,
                ReservationStatus::Cancelled,
                $actor,
                $trimmedReason,
                $metadata,
            );

            DB::afterCommit(static function () use ($cancelled, $actor, $trimmedReason): void {
                ReservationCancelled::dispatch($cancelled, $actor, $trimmedReason);
            });

            return $cancelled;
        });
    }
}
