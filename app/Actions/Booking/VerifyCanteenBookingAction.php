<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Models\Canteen;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Booking\CanteenQrPayloadService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Mesin verifikasi booking kantin untuk penjaga kantin, Admin, dan kiosk.
 *
 * Menerjemahkan hasil pemindaian QR / kode reservasi / PIN menjadi klasifikasi
 * terstruktur yang dapat langsung dipakai UI scanner: apakah kode sah, apakah
 * pemilik sah meja, dan apakah check-in boleh dikonfirmasi.
 *
 * Pemindaian ulang pada reservasi yang sudah check-in dan masih dalam slot
 * aktif menghasilkan bukti sah pemilik meja, sehingga petugas dapat
 * menyelesaikan sengketa kursi tanpa menebak-nebak.
 */
class VerifyCanteenBookingAction
{
    public const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly CanteenQrPayloadService $payloads,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Verifikasi satu input pemindai.
     *
     * @return array{
     *     status_code: string,
     *     is_valid_claim: bool,
     *     can_confirm_check_in: bool,
     *     headline: string,
     *     message: string,
     *     reservation_id: int|null,
     *     reservation_summary: array<string, mixed>|null
     * }
     */
    public function execute(string $rawInput, ?Canteen $canteen = null, ?User $actor = null): array
    {
        $parsed = $this->payloads->parseAndValidate($rawInput);

        if ($parsed['type'] === 'invalid') {
            return $this->invalidResult($parsed['error'], $canteen, $actor, 'invalid');
        }

        if ($parsed['type'] === 'pin' && $canteen === null) {
            return $this->invalidResult('pin_requires_canteen', $canteen, $actor, 'pin');
        }

        $reservation = $this->findReservation($parsed, $canteen);

        if (! $reservation instanceof Reservation) {
            return $this->invalidResult('not_found', $canteen, $actor, $parsed['type']);
        }

        $result = $this->classify($reservation, $canteen);

        $this->auditAttempt($reservation, $canteen, $actor, $result['status_code'], $parsed['type']);

        return $result;
    }

    /**
     * Cari reservasi kantin sesuai jenis input.
     *
     * @param  array{type: string, token: string|null, code: string|null, pin: string|null, is_signed: bool, error: string|null}  $parsed
     */
    private function findReservation(array $parsed, ?Canteen $canteen): ?Reservation
    {
        $query = Reservation::query()
            ->with(['user:id,name,nim_nip', 'canteenTable.canteen', 'timeSlot', 'checkedInBy:id,name'])
            ->whereNotNull('canteen_table_id');

        return match ($parsed['type']) {
            'qr' => $query->where('check_in_token', $parsed['token'])->first(),
            'code' => $query->where('code', $parsed['code'])->first(),
            'pin' => $canteen === null ? null : $query
                ->where('check_in_pin', $parsed['pin'])
                ->whereDate('service_date', CarbonImmutable::now(self::LOCAL_TIMEZONE)->toDateString())
                ->whereHas('canteenTable', fn ($table) => $table->where('canteen_id', $canteen->getKey()))
                ->orderBy('starts_at')
                ->first(),
            default => null,
        };
    }

    /**
     * Klasifikasi status reservasi menjadi hasil verifikasi terstruktur.
     *
     * @return array{
     *     status_code: string,
     *     is_valid_claim: bool,
     *     can_confirm_check_in: bool,
     *     headline: string,
     *     message: string,
     *     reservation_id: int|null,
     *     reservation_summary: array<string, mixed>|null
     * }
     */
    private function classify(Reservation $reservation, ?Canteen $canteen): array
    {
        $summary = $this->summarize($reservation);
        $reservationCanteen = $reservation->canteenTable?->canteen;
        $now = CarbonImmutable::now('UTC');

        if ($canteen !== null
            && $reservationCanteen !== null
            && (int) $reservationCanteen->getKey() !== (int) $canteen->getKey()) {
            return $this->result(
                'wrong_canteen',
                false,
                false,
                'Kantin Tidak Sesuai',
                sprintf(
                    'Booking ini milik %s (meja %s), bukan %s. Arahkan mahasiswa ke kantin yang benar.',
                    (string) $reservationCanteen->name,
                    (string) ($summary['table_code'] ?? '-'),
                    (string) $canteen->name,
                ),
                $summary,
            );
        }

        $graceMinutes = $this->graceMinutesFor($reservationCanteen);
        $startsAt = $reservation->starts_at?->utc();
        $endsAt = $reservation->ends_at?->utc();

        return match ($reservation->status) {
            ReservationStatus::Cancelled, ReservationStatus::Rejected => $this->result(
                'cancelled_or_rejected',
                false,
                false,
                'Reservasi Dibatalkan',
                'Reservasi ini sudah dibatalkan atau ditolak, sehingga meja tidak lagi menjadi hak mahasiswa.',
                $summary,
            ),
            ReservationStatus::NoShow, ReservationStatus::Expired, ReservationStatus::Completed => $this->result(
                'expired_or_noshow',
                false,
                false,
                'Reservasi Tidak Aktif',
                $this->inactiveMessage($reservation->status),
                $summary,
            ),
            ReservationStatus::CheckedIn => $endsAt !== null && $now->lessThanOrEqualTo($endsAt)
                ? $this->result(
                    'valid_already_checked_in',
                    true,
                    false,
                    'PEMILIK MEJA SAH & AKTIF',
                    $this->checkedInMessage($summary),
                    $summary,
                )
                : $this->result(
                    'expired_or_noshow',
                    false,
                    false,
                    'Sesi Meja Sudah Berakhir',
                    'Sesi meja ini sudah berakhir, sehingga klaim atas meja tidak lagi berlaku.',
                    $summary,
                ),
            ReservationStatus::Approved => $this->classifyApproved($startsAt, $now, $graceMinutes, $summary),
            ReservationStatus::Pending, ReservationStatus::Draft => $this->result(
                'not_active',
                false,
                false,
                'Reservasi Belum Aktif',
                'Reservasi ini belum disetujui. Minta mahasiswa menghubungi pengelola kantin.',
                $summary,
            ),
        };
    }

    /**
     * Klasifikasi reservasi berstatus approved berdasarkan window check-in.
     *
     * @param  array<string, mixed>  $summary
     * @return array{
     *     status_code: string,
     *     is_valid_claim: bool,
     *     can_confirm_check_in: bool,
     *     headline: string,
     *     message: string,
     *     reservation_id: int|null,
     *     reservation_summary: array<string, mixed>|null
     * }
     */
    private function classifyApproved(
        ?CarbonImmutable $startsAt,
        CarbonImmutable $now,
        int $graceMinutes,
        array $summary,
    ): array {
        if ($startsAt === null) {
            return $this->result(
                'expired_or_noshow',
                false,
                false,
                'Jadwal Tidak Lengkap',
                'Jadwal reservasi tidak lengkap sehingga check-in tidak dapat diverifikasi.',
                $summary,
            );
        }

        $windowStart = $startsAt->subMinutes(CheckInReservationAction::EARLY_WINDOW_MINUTES);
        $windowEnd = $startsAt->addMinutes($graceMinutes);

        if ($now->lessThan($windowStart)) {
            return $this->result(
                'too_early',
                false,
                false,
                'Belum Waktu Check-in',
                sprintf(
                    'Check-in baru dibuka pukul %s WIB (%d menit sebelum jadwal). Minta mahasiswa kembali saat window check-in dibuka.',
                    $windowStart->setTimezone(self::LOCAL_TIMEZONE)->format('H:i'),
                    CheckInReservationAction::EARLY_WINDOW_MINUTES,
                ),
                $summary,
            );
        }

        if ($now->greaterThan($windowEnd)) {
            return $this->result(
                'expired_or_noshow',
                false,
                false,
                'Batas Check-in Terlewat',
                sprintf(
                    'Batas check-in pukul %s WIB sudah terlewat. Reservasi akan ditandai tidak hadir dan meja dilepas untuk pengguna lain.',
                    $windowEnd->setTimezone(self::LOCAL_TIMEZONE)->format('H:i'),
                ),
                $summary,
            );
        }

        return $this->result(
            'valid_ready_checkin',
            true,
            true,
            'QR Valid — Siap Check-in',
            sprintf(
                'Meja %s di %s untuk %s pada %s. Konfirmasi check-in untuk mengaktifkan hak meja.',
                (string) ($summary['table_code'] ?? '-'),
                (string) ($summary['canteen_name'] ?? 'kantin'),
                (string) ($summary['student_name'] ?? 'mahasiswa'),
                (string) ($summary['time_range_label'] ?? '-'),
            ),
            $summary,
        );
    }

    /**
     * Ringkasan reservasi untuk kartu hasil verifikasi di UI scanner.
     *
     * @return array<string, mixed>
     */
    private function summarize(Reservation $reservation): array
    {
        $reservation->loadMissing(['user:id,name,nim_nip', 'canteenTable.canteen', 'timeSlot', 'checkedInBy:id,name']);

        $canteen = $reservation->canteenTable?->canteen;
        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);
        $graceMinutes = $this->graceMinutesFor($canteen);

        return [
            'id' => $reservation->getKey(),
            'code' => $reservation->code,
            'status' => $reservation->status->value,
            'status_label' => $reservation->status->label(),
            'canteen_id' => $canteen?->getKey(),
            'canteen_name' => $canteen?->name,
            'canteen_location' => $canteen?->location,
            'table_code' => $reservation->canteenTable?->code,
            'zone' => $reservation->canteenTable?->zone,
            'seat_count' => $reservation->canteenTable?->seat_count,
            'service_date' => $reservation->service_date?->toDateString(),
            'date_label' => $startLocal?->locale('id')->translatedFormat('l, j M Y'),
            'time_range_label' => $startLocal !== null && $endLocal !== null
                ? $startLocal->format('H:i').' – '.$endLocal->format('H:i').' WIB'
                : null,
            'window_start_local' => $startLocal?->subMinutes(CheckInReservationAction::EARLY_WINDOW_MINUTES)->format('H:i'),
            'window_end_local' => $startLocal?->addMinutes($graceMinutes)->format('H:i'),
            'student_name' => $reservation->user?->name,
            'student_nim' => $reservation->user?->nim_nip,
            'participant_count' => (int) $reservation->participant_count,
            'checked_in_at_local' => $reservation->checked_in_at !== null
                ? $reservation->checked_in_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'checked_in_by_name' => $reservation->checkedInBy?->name,
            'check_in_method' => $reservation->check_in_method,
        ];
    }

    /**
     * Grace period check-in milik kantin, atau default aplikasi.
     */
    private function graceMinutesFor(?Canteen $canteen): int
    {
        return $canteen instanceof Canteen
            ? (int) $canteen->no_show_grace_minutes
            : CheckInReservationAction::DEFAULT_GRACE_MINUTES;
    }

    /**
     * Pesan untuk reservasi yang sudah tidak aktif.
     */
    private function inactiveMessage(ReservationStatus $status): string
    {
        return match ($status) {
            ReservationStatus::NoShow => 'Reservasi ditandai tidak hadir karena melewati batas check-in. Meja sudah dilepas untuk pengguna lain.',
            ReservationStatus::Completed => 'Sesi meja ini sudah selesai dan reservasi tidak lagi aktif.',
            default => 'Reservasi sudah kedaluwarsa dan tidak lagi aktif.',
        };
    }

    /**
     * Pesan bukti sah pemilik meja saat pemindaian ulang.
     *
     * @param  array<string, mixed>  $summary
     */
    private function checkedInMessage(array $summary): string
    {
        return sprintf(
            '%s sudah check-in pada %s dan berhak atas meja %s sampai %s. Tunjukkan layar ini sebagai bukti sah jika terjadi sengketa meja.',
            (string) ($summary['student_name'] ?? 'Mahasiswa'),
            (string) ($summary['checked_in_at_local'] ?? '-'),
            (string) ($summary['table_code'] ?? '-'),
            (string) ($summary['time_range_label'] ?? '-'),
        );
    }

    /**
     * Hasil verifikasi saat input tidak dapat diproses.
     *
     * @return array{
     *     status_code: string,
     *     is_valid_claim: bool,
     *     can_confirm_check_in: bool,
     *     headline: string,
     *     message: string,
     *     reservation_id: int|null,
     *     reservation_summary: array<string, mixed>|null
     * }
     */
    private function invalidResult(
        ?string $error,
        ?Canteen $canteen,
        ?User $actor,
        string $inputType,
    ): array {
        $message = match ($error) {
            'invalid_signature' => 'Tanda tangan QR tidak sah. Minta mahasiswa membuka QR Pass terbaru dari aplikasi.',
            'malformed_payload' => 'Format QR tidak dikenali. Pastikan yang dipindai adalah QR Pass CampusSpace.',
            'missing_qr_parameter' => 'Tautan scanner tidak memuat parameter QR.',
            'nested_url' => 'Tautan QR tidak valid. Pindai ulang QR Pass dari aplikasi.',
            'empty_input' => 'Masukkan QR, kode reservasi, atau PIN terlebih dahulu.',
            'pin_requires_canteen' => 'Verifikasi PIN memerlukan pilihan kantin. Pilih kantin tempat Anda bertugas terlebih dahulu.',
            'not_found' => 'Reservasi tidak ditemukan. Periksa kembali kode/PIN atau minta mahasiswa membuka QR Pass terbaru.',
            default => 'Kode verifikasi tidak dikenali.',
        };

        $this->auditAttempt(null, $canteen, $actor, 'invalid_token', $inputType);

        return [
            'status_code' => 'invalid_token',
            'is_valid_claim' => false,
            'can_confirm_check_in' => false,
            'headline' => 'Kode Tidak Valid',
            'message' => $message,
            'reservation_id' => null,
            'reservation_summary' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array{
     *     status_code: string,
     *     is_valid_claim: bool,
     *     can_confirm_check_in: bool,
     *     headline: string,
     *     message: string,
     *     reservation_id: int|null,
     *     reservation_summary: array<string, mixed>|null
     * }
     */
    private function result(
        string $statusCode,
        bool $isValidClaim,
        bool $canConfirmCheckIn,
        string $headline,
        string $message,
        array $summary,
    ): array {
        return [
            'status_code' => $statusCode,
            'is_valid_claim' => $isValidClaim,
            'can_confirm_check_in' => $canConfirmCheckIn,
            'headline' => $headline,
            'message' => $message,
            'reservation_id' => $summary['id'] ?? null,
            'reservation_summary' => $summary,
        ];
    }

    /**
     * Catat jejak audit verifikasi tanpa menyimpan token/PIN mentah.
     */
    private function auditAttempt(
        ?Reservation $reservation,
        ?Canteen $canteen,
        ?User $actor,
        string $statusCode,
        string $inputType,
    ): void {
        $subject = $reservation ?? $canteen;

        if (! $subject instanceof Model) {
            return;
        }

        $isSuccess = in_array($statusCode, ['valid_ready_checkin', 'valid_already_checked_in'], true);

        $this->audit->record(
            $isSuccess ? 'canteen.verify.success' : 'canteen.verify.failed',
            $subject,
            $actor,
            [],
            [
                'status_code' => $statusCode,
                'input_type' => $inputType,
                'canteen_id' => $canteen?->getKey(),
            ],
        );
    }
}
