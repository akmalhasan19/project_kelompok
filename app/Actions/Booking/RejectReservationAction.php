<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Events\ReservationRejected;
use App\Exceptions\BookingConflictException;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\StateTransitionService;
use Illuminate\Support\Facades\DB;

/**
 * Penolakan reservasi oleh Manager/Admin dalam satu transaksi.
 *
 * Mewajibkan alasan, melepas klaim slot bila ada melalui StateTransitionService,
 * menulis history & audit, dan memicu event setelah commit.
 */
class RejectReservationAction
{
    public function __construct(
        private readonly StateTransitionService $transitions,
    ) {}

    public function execute(
        Reservation $reservation,
        User $actor,
        string $reason,
    ): Reservation {
        $trimmedReason = trim($reason);

        return DB::transaction(function () use ($reservation, $actor, $trimmedReason): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($current->status !== ReservationStatus::Pending) {
                throw BookingConflictException::forReason(
                    'Reservasi tidak lagi berstatus menunggu persetujuan. Silakan segarkan antrean.',
                );
            }

            $rejected = $this->transitions->apply(
                $current,
                ReservationStatus::Rejected,
                $actor,
                $trimmedReason,
            );

            DB::afterCommit(static function () use ($rejected, $actor, $trimmedReason): void {
                ReservationRejected::dispatch($rejected, $actor, $trimmedReason);
            });

            return $rejected;
        });
    }
}
