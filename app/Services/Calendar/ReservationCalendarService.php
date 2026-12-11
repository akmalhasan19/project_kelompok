<?php

namespace App\Services\Calendar;

use App\Actions\Booking\CheckInReservationAction;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
use InvalidArgumentException;

/**
 * Mengubah satu `Reservation` menjadi string iCalendar (.ics, RFC 5545).
 *
 * Satu-satunya tempat aturan status unduhan dan format file kalender.
 */
class ReservationCalendarService
{
    private const MAX_LINE_OCTETS = 75;

    /**
     * Hanya reservasi disetujui atau sedang check-in yang boleh diunduh.
     */
    public function canDownload(Reservation $reservation): bool
    {
        return in_array($reservation->status, [
            ReservationStatus::Approved,
            ReservationStatus::CheckedIn,
        ], true);
    }

    /**
     * Susun isi file .ics untuk satu reservasi.
     *
     * @throws InvalidArgumentException bila status tidak boleh diunduh atau waktu belum lengkap.
     */
    public function toICalendar(Reservation $reservation): string
    {
        if (! $this->canDownload($reservation)) {
            throw new InvalidArgumentException('Reservasi dengan status ini tidak dapat diekspor ke kalender.');
        }

        if ($reservation->starts_at === null || $reservation->ends_at === null) {
            throw new InvalidArgumentException('Reservasi belum memiliki waktu mulai dan selesai.');
        }

        $reservation->loadMissing(['facility.building', 'canteenTable.canteen']);

        $summary = $this->summary($reservation);
        $location = $this->location($reservation);
        $utcFormat = 'Ymd\THis\Z';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CampusSpace//Reservasi//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:{$reservation->code}@campusspace",
            'DTSTAMP:'.now('UTC')->format($utcFormat),
            'DTSTART:'.$reservation->starts_at->utc()->format($utcFormat),
            'DTEND:'.$reservation->ends_at->utc()->format($utcFormat),
            'SUMMARY:'.$this->escapeText($summary),
        ];

        if ($location !== null && $location !== '') {
            $lines[] = 'LOCATION:'.$this->escapeText($location);
        }

        $lines[] = 'DESCRIPTION:'.$this->escapeText($this->description($reservation));
        $lines[] = 'BEGIN:VALARM';
        $lines[] = 'ACTION:DISPLAY';
        $lines[] = 'TRIGGER:-PT'.CheckInReservationAction::EARLY_WINDOW_MINUTES.'M';
        $lines[] = 'DESCRIPTION:'.$this->escapeText($summary);
        $lines[] = 'END:VALARM';
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        $folded = array_map(fn (string $line): string => $this->foldLine($line), $lines);

        return implode("\r\n", $folded)."\r\n";
    }

    private function summary(Reservation $reservation): string
    {
        if ($reservation->facility_id !== null) {
            return "{$reservation->facility?->name} ({$reservation->code})";
        }

        $table = $reservation->canteenTable;

        return "{$table?->canteen?->name} · Meja {$table?->code} ({$reservation->code})";
    }

    private function location(Reservation $reservation): ?string
    {
        if ($reservation->facility_id !== null) {
            return $reservation->facility?->building?->name;
        }

        return $reservation->canteenTable?->canteen?->location;
    }

    private function description(Reservation $reservation): string
    {
        $lines = ["Kode reservasi: {$reservation->code}"];

        if (filled($reservation->purpose)) {
            $lines[] = "Tujuan: {$reservation->purpose}";
        }

        $lines[] = "Peserta: {$reservation->participant_count} orang";

        if (filled($reservation->contact_name)) {
            $lines[] = "Kontak: {$reservation->contact_name}";
        }

        $lines[] = 'Status: '.$reservation->status->label();

        return implode("\n", $lines);
    }

    /**
     * Escape nilai teks sesuai RFC 5545 (backslash lebih dulu).
     */
    private function escapeText(string $value): string
    {
        $value = str_replace(['\\', ';', ','], ['\\\\', '\\;', '\\,'], $value);

        return str_replace(["\r\n", "\r", "\n"], '\\n', $value);
    }

    /**
     * Potong baris logis menjadi maksimal 75 oktet tanpa memecah karakter UTF-8.
     * Baris lanjutan diawali satu spasi (yang dihitung dalam batas oktet).
     */
    private function foldLine(string $line): string
    {
        if (strlen($line) <= self::MAX_LINE_OCTETS) {
            return $line;
        }

        $chunks = [];
        $current = '';
        $limit = self::MAX_LINE_OCTETS;

        foreach (mb_str_split($line, 1, 'UTF-8') as $char) {
            if (strlen($current) + strlen($char) > $limit) {
                $chunks[] = $current;
                $current = '';
                $limit = self::MAX_LINE_OCTETS - 1;
            }

            $current .= $char;
        }

        $chunks[] = $current;

        return implode("\r\n ", $chunks);
    }
}
