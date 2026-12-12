<?php

namespace App\Services\Booking;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\CarbonImmutable;

/**
 * Satu-satunya tempat aturan eligibilitas dan payload Bukti Persetujuan
 * Peminjaman Ruangan siap cetak.
 *
 * Bukti hanya berlaku untuk reservasi ruangan berstatus `approved` atau
 * `checked_in`; reservasi meja kantin ditolak karena memakai QR Pass kantin.
 */
class RoomApprovalPassService
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    /**
     * Apakah reservasi boleh dicetak sebagai Bukti Persetujuan Ruangan.
     */
    public function canPrint(Reservation $reservation): bool
    {
        return $reservation->facility_id !== null
            && in_array($reservation->status, [
                ReservationStatus::Approved,
                ReservationStatus::CheckedIn,
            ], true);
    }

    /**
     * Payload lengkap satu bukti persetujuan ruangan untuk halaman cetak.
     *
     * @return array{
     *     reservation_id: int|null,
     *     code: string|null,
     *     status: string,
     *     status_label: string,
     *     facility_name: string|null,
     *     facility_code: string|null,
     *     facility_type: string|null,
     *     building_name: string|null,
     *     building_address: string|null,
     *     service_date_label: string|null,
     *     time_range_label: string|null,
     *     duration_label: string|null,
     *     participant_count: int|null,
     *     purpose: string|null,
     *     applicant_name: string|null,
     *     applicant_nim_nip: string|null,
     *     contact_name: string|null,
     *     contact_phone: string|null,
     *     approved_by_name: string,
     *     approved_at_local: string|null,
     *     verification_url: string,
     *     printed_at_local: string
     * }
     */
    public function payload(Reservation $reservation): array
    {
        $facility = $reservation->facility;
        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

        return [
            'reservation_id' => $reservation->getKey(),
            'code' => $reservation->code,
            'status' => $reservation->status->value,
            'status_label' => $reservation->status->label(),
            'facility_name' => $facility?->name,
            'facility_code' => $facility?->code,
            'facility_type' => $facility?->facilityType?->name,
            'building_name' => $facility?->building?->name,
            'building_address' => $facility?->building?->address,
            'service_date_label' => $startLocal !== null
                ? $startLocal->locale('id')->translatedFormat('l, j F Y')
                : $reservation->service_date?->locale('id')->translatedFormat('l, j F Y'),
            'time_range_label' => $startLocal !== null && $endLocal !== null
                ? $startLocal->format('H:i').' – '.$endLocal->format('H:i').' WIB'
                : null,
            'duration_label' => $this->durationLabel($reservation),
            'participant_count' => $reservation->participant_count,
            'purpose' => $reservation->purpose,
            'applicant_name' => $reservation->user?->name,
            'applicant_nim_nip' => $reservation->user?->nim_nip,
            'contact_name' => $reservation->contact_name ?? $reservation->user?->name,
            'contact_phone' => $reservation->contact_phone ?? $reservation->user?->phone,
            'approved_by_name' => $reservation->approvedBy->name ?? 'Persetujuan Otomatis Sistem',
            'approved_at_local' => $reservation->approved_at !== null
                ? $reservation->approved_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'verification_url' => route('bookings.show', $reservation),
            'printed_at_local' => CarbonImmutable::now(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB',
        ];
    }

    /**
     * Label durasi reservasi dalam jam/menit, mis. `2 Jam` atau `1 Jam 30 Menit`.
     */
    private function durationLabel(Reservation $reservation): ?string
    {
        if ($reservation->starts_at === null || $reservation->ends_at === null) {
            return null;
        }

        $durationMinutes = (int) $reservation->starts_at->diffInMinutes($reservation->ends_at);

        if ($durationMinutes <= 0) {
            return null;
        }

        $hours = intdiv($durationMinutes, 60);
        $minutes = $durationMinutes % 60;

        if ($hours > 0 && $minutes === 0) {
            return "{$hours} Jam";
        }

        return $hours > 0
            ? "{$hours} Jam {$minutes} Menit"
            : "{$minutes} Menit";
    }
}
