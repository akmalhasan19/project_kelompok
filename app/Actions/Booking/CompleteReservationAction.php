<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Exceptions\BookingConflictException;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Penyelesaian reservasi yang sedang dipakai sebelum jadwal berakhir.
 *
 * Hanya reservasi berstatus Check-in yang dapat diselesaikan lebih awal;
 * request kedua untuk reservasi yang sudah selesai selalu ditolak dengan
 * HTTP 409.
 */
class CompleteReservationAction
{
    public function __construct(
        private readonly StateTransitionService $transitions,
    ) {}

    /**
     * Periksa apakah reservasi dapat diselesaikan pada waktu ini.
     *
     * @return array{allowed: bool, reason: string|null}
     */
    public function canComplete(Reservation $reservation, ?CarbonInterface $now = null): array
    {
        if ($reservation->status === ReservationStatus::Completed) {
            return [
                'allowed' => false,
                'reason' => 'Reservasi ini sudah selesai sebelumnya.',
            ];
        }

        if ($reservation->status !== ReservationStatus::CheckedIn) {
            return [
                'allowed' => false,
                'reason' => 'Penyelesaian hanya dapat dilakukan pada reservasi berstatus Check-in.',
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
        ];
    }

    /**
     * Selesaikan reservasi dalam transaksi dengan lock baris reservasi.
     */
    public function execute(Reservation $reservation, User $actor): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $check = $this->canComplete($current);

            if (! $check['allowed']) {
                throw BookingConflictException::forReason(
                    $check['reason'] ?? 'Reservasi tidak dapat diselesaikan saat ini.',
                );
            }

            return $this->transitions->apply(
                $current,
                ReservationStatus::Completed,
                $actor,
                'Selesai lebih awal oleh pengguna.',
                ['triggered_by' => 'user:complete'],
            );
        });
    }
}
