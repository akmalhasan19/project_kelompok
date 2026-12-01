<?php

namespace App\Enums;

/**
 * Status reservasi beserta state machine yang diizinkan.
 */
enum ReservationStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case NoShow = 'no_show';

    /**
     * Label status untuk UI dan notifikasi.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::CheckedIn => 'Check-in',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Rejected => 'Ditolak',
            self::Expired => 'Kedaluwarsa',
            self::NoShow => 'Tidak hadir',
        };
    }

    /**
     * Status yang masih menahan slot/meja.
     */
    public function isHolding(): bool
    {
        return in_array($this, [self::Pending, self::Approved, self::CheckedIn], true);
    }

    /**
     * Status akhir yang tidak dapat berubah lagi.
     */
    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * Status tujuan yang sah dari status ini.
     *
     * Peta ini mengikuti tabel transisi pada section 9.2 dokumen rencana.
     * `draft → approved` dipakai booking kantin auto-approve dan
     * `checked_in → cancelled` dipakai force-cancel oleh admin (EC-06).
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Pending, self::Approved, self::Cancelled, self::Expired],
            self::Pending => [self::Approved, self::Rejected, self::Cancelled, self::Expired],
            self::Approved => [self::CheckedIn, self::Cancelled, self::NoShow, self::Expired],
            self::CheckedIn => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled, self::Rejected, self::Expired, self::NoShow => [],
        };
    }

    /**
     * Apakah transisi ke status tujuan diizinkan.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
