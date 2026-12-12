<?php

namespace App\Services\Booking;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\URL;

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
     * URL verifikasi publik bertanda tangan untuk bukti persetujuan ruangan.
     *
     * URL ini dapat dibuka tanpa login oleh petugas gedung/satpam/laboran
     * dan kedaluwarsa integritasnya bergantung pada `APP_KEY` Laravel.
     */
    public function verificationUrl(Reservation $reservation): string
    {
        return URL::signedRoute('room-pass.verify', ['reservation' => $reservation]);
    }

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
            'verification_url' => $this->verificationUrl($reservation),
            'printed_at_local' => CarbonImmutable::now(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB',
        ];
    }

    /**
     * Payload minimal & non-sensitif untuk halaman verifikasi publik.
     *
     * Status dinilai secara *live* pada saat pemindaian QR: reservasi yang
     * dicetak saat `approved` lalu dibatalkan tetap tampil `invalid`,
     * bukan error. Payload ini tidak pernah menyertakan email, nomor
     * telepon, maupun NIM/NIP pemohon.
     *
     * @return array{
     *     code: string|null,
     *     status: string,
     *     status_label: string,
     *     is_valid: bool,
     *     validity_badge: 'valid'|'ended'|'invalid',
     *     validity_message: string,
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
     *     approved_by_name: string|null,
     *     approved_at_local: string|null,
     *     checked_in_at_local: string|null,
     *     verified_at_local: string
     * }
     */
    public function verificationPayload(Reservation $reservation, ?CarbonInterface $now = null): array
    {
        $nowUtc = $now !== null
            ? CarbonImmutable::instance($now)
            : CarbonImmutable::now('UTC');
        $facility = $reservation->facility;
        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);
        $isPastEnd = $reservation->ends_at !== null
            && ! $reservation->ends_at->greaterThan($nowUtc);

        $validityBadge = match (true) {
            in_array($reservation->status, [
                ReservationStatus::Cancelled,
                ReservationStatus::Rejected,
                ReservationStatus::Expired,
                ReservationStatus::NoShow,
                ReservationStatus::Pending,
                ReservationStatus::Draft,
            ], true) => 'invalid',
            $reservation->status === ReservationStatus::Completed => 'ended',
            $isPastEnd => 'ended',
            default => 'valid',
        };

        $validityMessage = match ($reservation->status) {
            ReservationStatus::Approved, ReservationStatus::CheckedIn => $isPastEnd
                ? 'Jadwal penggunaan ruangan telah berakhir.'
                : 'Bukti persetujuan sah dan masih berlaku.',
            ReservationStatus::Completed => 'Reservasi telah selesai — jadwal penggunaan ruangan telah berakhir.',
            ReservationStatus::Cancelled => 'Reservasi ini telah dibatalkan — bukti cetak tidak lagi berlaku.',
            ReservationStatus::Rejected => 'Reservasi ini ditolak — bukti cetak tidak berlaku.',
            ReservationStatus::Expired => 'Reservasi ini telah kedaluwarsa — bukti cetak tidak berlaku.',
            ReservationStatus::NoShow => 'Reservasi ditandai tidak hadir (no-show) — bukti cetak tidak berlaku.',
            ReservationStatus::Pending => 'Reservasi masih menunggu persetujuan — bukti persetujuan belum diterbitkan.',
            ReservationStatus::Draft => 'Reservasi masih berupa draf — bukti persetujuan belum diterbitkan.',
        };

        $approvedByName = $reservation->approvedBy?->name;

        if ($approvedByName === null && in_array($reservation->status, [
            ReservationStatus::Approved,
            ReservationStatus::CheckedIn,
            ReservationStatus::Completed,
        ], true)) {
            $approvedByName = 'Persetujuan Otomatis Sistem';
        }

        return [
            'code' => $reservation->code,
            'status' => $reservation->status->value,
            'status_label' => $reservation->status->label(),
            'is_valid' => $validityBadge === 'valid',
            'validity_badge' => $validityBadge,
            'validity_message' => $validityMessage,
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
            'approved_by_name' => $approvedByName,
            'approved_at_local' => $reservation->approved_at !== null
                ? $reservation->approved_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'checked_in_at_local' => $reservation->checked_in_at !== null
                ? $reservation->checked_in_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'verified_at_local' => $nowUtc->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i:s').' WIB',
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
