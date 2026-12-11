<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Events\ReservationCancelled;
use App\Events\ReservationRejected;
use App\Exceptions\BookingConflictException;
use App\Models\BlackoutDate;
use App\Models\Reservation;
use App\Models\User;
use App\Services\BlackoutDateService;
use App\Services\Booking\StateTransitionService;
use Illuminate\Support\Facades\DB;

/**
 * Tindak lanjut reservasi yang terdampak jadwal blackout.
 *
 * Hanya reservasi `pending` (ditolak) dan `approved` (dibatalkan) yang dapat
 * diresolusi. Reservasi `checked_in` sengaja ditolak agar Manager tidak
 * membatalkan sesi yang sedang berjalan; Admin tetap dapat memakai
 * force-cancel bila diperlukan (EC-06).
 */
class ResolveBlackoutReservationAction
{
    public function __construct(
        private readonly StateTransitionService $transitions,
        private readonly BlackoutDateService $blackouts,
    ) {}

    public function execute(
        BlackoutDate $blackout,
        Reservation $reservation,
        User $actor,
        ?string $reason = null,
    ): Reservation {
        $trimmedReason = $reason !== null ? trim($reason) : '';

        return DB::transaction(function () use ($blackout, $reservation, $actor, $trimmedReason): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            /** @var BlackoutDate|null $lockedBlackout */
            $lockedBlackout = BlackoutDate::query()
                ->whereKey($blackout->getKey())
                ->first();

            if (! $lockedBlackout instanceof BlackoutDate
                || (int) $lockedBlackout->facility_id !== (int) $current->facility_id) {
                throw BookingConflictException::forReason(
                    'Blackout tidak lagi berlaku untuk reservasi ini. Silakan segarkan halaman.',
                );
            }

            if (! $this->blackouts->overlapsReservation($lockedBlackout, $current)) {
                throw BookingConflictException::forReason(
                    'Reservasi tidak lagi beririsan dengan jadwal blackout. Silakan segarkan halaman.',
                );
            }

            $metadata = [
                'blackout_id' => $lockedBlackout->getKey(),
                'triggered_by' => 'blackout:resolve',
            ];

            if ($current->status === ReservationStatus::Pending) {
                $resolvedReason = $trimmedReason !== ''
                    ? $trimmedReason
                    : "Terdampak jadwal blackout: {$lockedBlackout->title}.";

                $rejected = $this->transitions->apply(
                    $current,
                    ReservationStatus::Rejected,
                    $actor,
                    $resolvedReason,
                    $metadata,
                );

                DB::afterCommit(static function () use ($rejected, $actor, $resolvedReason): void {
                    ReservationRejected::dispatch($rejected, $actor, $resolvedReason);
                });

                return $rejected;
            }

            if ($current->status === ReservationStatus::Approved) {
                $resolvedReason = $trimmedReason !== ''
                    ? $trimmedReason
                    : "Dibatalkan karena jadwal blackout: {$lockedBlackout->title}.";

                $cancelled = $this->transitions->apply(
                    $current,
                    ReservationStatus::Cancelled,
                    $actor,
                    $resolvedReason,
                    $metadata,
                );

                DB::afterCommit(static function () use ($cancelled, $actor, $resolvedReason): void {
                    ReservationCancelled::dispatch($cancelled, $actor, $resolvedReason);
                });

                return $cancelled;
            }

            if ($current->status === ReservationStatus::CheckedIn) {
                throw BookingConflictException::forReason(
                    'Reservasi sedang berlangsung (check-in). Selesaikan pemakaian atau hubungi Admin untuk force-cancel.',
                );
            }

            throw BookingConflictException::forReason(
                'Reservasi berstatus '.$current->status->label().' tidak dapat diresolusi lewat jalur blackout.',
            );
        });
    }
}
