<?php

namespace App\Services\Report;

use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exporter CSV untuk laporan reservasi dengan UTF-8 BOM dan formula injection escaping.
 */
class ReservationCsvExport
{
    public const DELIMITER = ',';

    /**
     * Header kolom CSV yang konsisten.
     *
     * @var array<int, string>
     */
    public const HEADERS = [
        'Kode Reservasi',
        'Tipe',
        'Fasilitas / Meja',
        'Lokasi',
        'Pemesan',
        'Email',
        'Tanggal Layanan',
        'Waktu (WIB)',
        'Peserta',
        'Status',
        'Keperluan',
    ];

    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    /**
     * Hasilkan response streaming CSV sesuai filter aktif.
     */
    public function download(ReportFilter $filter): StreamedResponse
    {
        $timestamp = CarbonImmutable::now(ReportFilter::LOCAL_TIMEZONE)->format('Ymd-His');
        $filename = "laporan-reservasi-{$timestamp}.csv";

        return response()->streamDownload(function () use ($filter): void {
            // Cegah notice/warning/deprecation runtime (mis. pada PHP yang
            // lebih baru dari versi terpin) tercetak ke php://output dan
            // merusak isi CSV. Pesan tetap dicatat lewat log_errors, hanya
            // tidak ditampilkan ke aliran download.
            $previousDisplayErrors = ini_set('display_errors', '0');
            $handle = false;

            try {
                $handle = fopen('php://output', 'w');
                if ($handle === false) {
                    return;
                }

                // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar.
                fwrite($handle, "\xEF\xBB\xBF");

                fputcsv($handle, self::HEADERS, self::DELIMITER);

                $this->reportService->queryForExport($filter)->chunk(200, function ($reservations) use ($handle): void {
                    foreach ($reservations as $reservation) {
                        /** @var Reservation $reservation */
                        $row = $this->reportService->formatReservationRow($reservation);

                        fputcsv($handle, [
                            $this->sanitizeCell($row['code']),
                            $this->sanitizeCell($row['resource_type_label']),
                            $this->sanitizeCell($row['resource_name']),
                            $this->sanitizeCell($row['location']),
                            $this->sanitizeCell($row['user_name']),
                            $this->sanitizeCell($row['user_email']),
                            $this->sanitizeCell($row['service_date']),
                            $this->sanitizeCell($row['time_range_label']),
                            (string) $row['participant_count'],
                            $this->sanitizeCell($row['status_label']),
                            $this->sanitizeCell($row['purpose']),
                        ], self::DELIMITER);
                    }
                });
            } finally {
                if (is_resource($handle)) {
                    fclose($handle);
                }

                if ($previousDisplayErrors !== false) {
                    ini_set('display_errors', $previousDisplayErrors);
                }
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Lindungi sel CSV dari formula injection (OWASP CSV Injection).
     *
     * Nilai yang diawali `=`, `+`, `-`, `@`, tab, atau carriage return
     * diberi prefiks tanda kutip tunggal agar tidak dieksekusi sebagai rumus.
     */
    public function sanitizeCell(string $value): string
    {
        $trimmed = ltrim($value, " \t\r\n");

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        if ($value !== '' && in_array($value[0], ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
