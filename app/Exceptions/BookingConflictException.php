<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Konflik booking yang aman ditampilkan ke pengguna (HTTP 409).
 */
class BookingConflictException extends RuntimeException
{
    public function __construct(string $message, private readonly string $conflictCode = 'booking_conflict')
    {
        parent::__construct($message);
    }

    /**
     * Konflik karena aturan ketersediaan menolak permintaan.
     */
    public static function forReason(string $reason): self
    {
        return new self($reason, 'availability');
    }

    /**
     * Konflik karena slot meja sudah diklaim reservasi lain.
     */
    public static function slotTaken(): self
    {
        return new self('Slot meja tersebut baru saja dipesan pengguna lain. Silakan pilih slot lain.', 'slot_taken');
    }

    /**
     * Konflik karena penulisan bersamaan gagal (unique/deadlock).
     */
    public static function concurrent(): self
    {
        return new self('Permintaan bentrok dengan proses lain. Silakan coba lagi.', 'concurrent');
    }

    /**
     * Kode konflik yang aman untuk UI.
     */
    public function conflictCode(): string
    {
        return $this->conflictCode;
    }
}
