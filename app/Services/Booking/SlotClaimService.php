<?php

namespace App\Services\Booking;

use App\Exceptions\BookingConflictException;
use App\Models\Reservation;
use App\Models\SlotClaim;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

/**
 * Membuat dan melepas klaim slot meja kantin.
 */
class SlotClaimService
{
    /**
     * Klaim kombinasi meja/slot/tanggal untuk sebuah reservasi.
     */
    public function claim(Reservation $reservation): SlotClaim
    {
        if ($reservation->canteen_table_id === null
            || $reservation->time_slot_id === null
            || $reservation->service_date === null) {
            throw new InvalidArgumentException('Reservasi kantin harus memiliki meja, slot, dan tanggal layanan.');
        }

        try {
            return $reservation->slotClaim()->create([
                'canteen_table_id' => $reservation->canteen_table_id,
                'time_slot_id' => $reservation->time_slot_id,
                'service_date' => $reservation->service_date->toDateString(),
            ]);
        } catch (QueryException $exception) {
            if (self::isUniqueViolation($exception)) {
                throw BookingConflictException::slotTaken();
            }

            throw $exception;
        }
    }

    /**
     * Lepas klaim milik reservasi (cancel/reject/expire/no-show).
     *
     * Baris dihapus agar unique `(meja, slot, tanggal)` tetap dapat dipakai
     * ulang pada SQLite maupun MySQL tanpa partial index.
     */
    public function release(Reservation $reservation): void
    {
        SlotClaim::query()
            ->where('reservation_id', $reservation->getKey())
            ->delete();
    }

    /**
     * Apakah exception berasal dari pelanggaran unique constraint.
     *
     * SQLite dan MySQL memakai SQLSTATE `23000` untuk seluruh pelanggaran
     * integritas, sehingga kode saja tidak cukup: pesan error juga harus
     * menyebut unique agar pelanggaran foreign key tidak salah diklasifikasi.
     */
    public static function isUniqueViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'foreign key')) {
            return false;
        }

        if (str_contains($message, 'unique constraint')
            || str_contains($message, 'duplicate entry')
            || str_contains($message, 'unique violation')) {
            return true;
        }

        return (string) $exception->getCode() === '23000'
            && (str_contains($message, 'slot_claims')
                || str_contains($message, 'reservations.code'));
    }

    /**
     * Apakah exception berasal dari deadlock atau lock wait timeout.
     */
    public static function isConcurrencyViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'deadlock')
            || str_contains($message, 'database is locked')
            || str_contains($message, 'lock wait timeout')
            || str_contains($message, 'serialization failure');
    }
}
