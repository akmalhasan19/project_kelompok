<?php

namespace App\Services\Booking;

use App\Models\Reservation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Satu-satunya tempat penyimpanan, penghapusan, streaming, dan metadata
 * lampiran dokumen pendukung reservasi ruangan.
 *
 * Berkas selalu disimpan di disk privat dengan nama buatan server
 * (`reservation-attachments/{YYYY-MM}/{ULID}.{ext}`) dan hanya dapat diakses
 * lewat endpoint terotorisasi; tidak pernah melalui URL publik storage.
 */
class ReservationAttachmentService
{
    private const PATH_PREFIX = 'reservation-attachments/';

    private const MAX_ORIGINAL_NAME_LENGTH = 180;

    /**
     * Nama disk privat untuk lampiran dari `config('booking.attachment')`.
     */
    public function diskName(): string
    {
        $disk = config('booking.attachment.disk');

        return is_string($disk) && $disk !== '' ? $disk : 'attachments';
    }

    /**
     * Batas ukuran lampiran dalam kilobyte dari `config('booking.attachment')`.
     */
    public function maxKb(): int
    {
        $maxKb = config('booking.attachment.max_kb');

        return is_numeric($maxKb) && (int) $maxKb > 0 ? (int) $maxKb : 5120;
    }

    /**
     * Simpan berkas unggahan sebagai lampiran baru dengan nama server.
     *
     * MIME terdeteksi dari isi berkas (bukan nama kiriman pengguna) dan nama
     * asli disanitasi sebelum dicatat. Hasilnya siap disimpan ke empat kolom
     * `attachment_*` pada reservasi.
     *
     * @return array{attachment_path: string, attachment_original_name: string, attachment_mime_type: string, attachment_size: int}
     */
    public function storeUploadedFile(UploadedFile $file): array
    {
        $mimeType = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');
        $extension = $this->extensionForMimeType($mimeType, $file);
        $directory = self::PATH_PREFIX.now()->format('Y-m');
        $path = $file->storeAs(
            $directory,
            Str::ulid()->toBase32().'.'.$extension,
            $this->diskName(),
        );

        if (! is_string($path)) {
            throw new RuntimeException('Gagal menyimpan lampiran dokumen pendukung.');
        }

        return [
            'attachment_path' => $path,
            'attachment_original_name' => $this->sanitizeOriginalName($file->getClientOriginalName(), $extension),
            'attachment_mime_type' => $mimeType,
            'attachment_size' => (int) $file->getSize(),
        ];
    }

    /**
     * Hapus satu berkas lampiran dari disk privat.
     *
     * Path di luar prefix `reservation-attachments/` ditolak diam-diam agar
     * nilai korup atau traversal tidak dapat menghapus berkas lain.
     */
    public function deleteFile(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (! str_starts_with($path, self::PATH_PREFIX) || str_contains($path, '..')) {
            return;
        }

        Storage::disk($this->diskName())->delete($path);
    }

    /**
     * Stream berkas lampiran satu reservasi dengan header keamanan ketat.
     */
    public function streamResponse(Reservation $reservation, bool $download = false): StreamedResponse
    {
        $path = $reservation->attachment_path;

        abort_if(
            ! $reservation->hasAttachment()
            || $path === null
            || ! Storage::disk($this->diskName())->exists($path),
            404,
        );

        $disk = $this->diskName();
        $mimeType = $reservation->attachment_mime_type !== null && $reservation->attachment_mime_type !== ''
            ? $reservation->attachment_mime_type
            : (string) Storage::disk($disk)->mimeType($path);
        $filename = $reservation->attachment_original_name !== null && $reservation->attachment_original_name !== ''
            ? $this->sanitizeOriginalName($reservation->attachment_original_name, $this->extensionForMimeType($mimeType, null))
            : basename($path);
        $disposition = ($download ? 'attachment' : 'inline')
            .'; filename="'.str_replace(['\\', '"'], ['', ''], $filename).'"';

        $headers = [
            'Content-Type' => $mimeType !== '' ? $mimeType : 'application/octet-stream',
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Security-Policy' => 'sandbox',
        ];

        if ($reservation->attachment_size !== null) {
            $headers['Content-Length'] = (string) $reservation->attachment_size;
        }

        return response()->stream(function () use ($disk, $path): void {
            $stream = Storage::disk($disk)->readStream($path);

            if (! is_resource($stream)) {
                return;
            }

            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, $headers);
    }

    /**
     * Metadata lampiran untuk payload halaman, atau `null` bila belum ada.
     *
     * Hanya metadata aman dan URL endpoint terotorisasi yang diekspos;
     * path fisik penyimpanan di disk tidak pernah ikut terkirim.
     *
     * @return array{name: string, mime_type: string, size: int, size_label: string, is_pdf: bool, preview_url: string, download_url: string}|null
     */
    public function metadataPayload(Reservation $reservation): ?array
    {
        if (! $reservation->hasAttachment()) {
            return null;
        }

        $mimeType = (string) ($reservation->attachment_mime_type ?? '');
        $size = (int) ($reservation->attachment_size ?? 0);

        return [
            'name' => (string) ($reservation->attachment_original_name ?? basename((string) $reservation->attachment_path)),
            'mime_type' => $mimeType,
            'size' => $size,
            'size_label' => $this->sizeLabel($size),
            'is_pdf' => $mimeType === 'application/pdf',
            'preview_url' => route('bookings.attachment', ['reservation' => $reservation]),
            'download_url' => route('bookings.attachment', ['reservation' => $reservation, 'download' => 1]),
        ];
    }

    /**
     * Ekstensi berkas aman untuk MIME aktual berkas.
     */
    private function extensionForMimeType(string $mimeType, ?UploadedFile $file): string
    {
        $extensions = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];

        if (isset($extensions[$mimeType])) {
            return $extensions[$mimeType];
        }

        $guessed = $file !== null ? strtolower((string) $file->extension()) : '';

        if ($guessed !== '' && ctype_alnum($guessed)) {
            return $guessed;
        }

        $clientExtension = $file !== null
            ? strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION))
            : '';

        return $clientExtension !== '' && ctype_alnum($clientExtension) ? $clientExtension : 'pdf';
    }

    /**
     * Sanitasi nama asli: buang path separator, kutip, dan karakter kontrol,
     * lalu batasi panjang maksimal 180 karakter sambil mempertahankan ekstensi.
     */
    private function sanitizeOriginalName(string $originalName, string $extension): string
    {
        $name = basename(str_replace('\\', '/', $originalName));
        $name = preg_replace('/[\x00-\x1F\x7F"\'`]/u', '', $name) ?? '';
        $name = trim($name);

        if ($name === '') {
            return 'lampiran.'.$extension;
        }

        if (mb_strlen($name) <= self::MAX_ORIGINAL_NAME_LENGTH) {
            return $name;
        }

        $nameExtension = pathinfo($name, PATHINFO_EXTENSION);
        $suffix = $nameExtension !== '' ? '.'.$nameExtension : '';
        $stemLength = max(0, self::MAX_ORIGINAL_NAME_LENGTH - mb_strlen($suffix));

        return rtrim(mb_substr($name, 0, $stemLength)).$suffix;
    }

    /**
     * Label ukuran berkas yang mudah dibaca, mis. `420 KB` atau `1.5 MB`.
     */
    private function sizeLabel(int $size): string
    {
        if ($size < 1024) {
            return $size.' B';
        }

        $value = $size < 1024 * 1024
            ? $size / 1024
            : $size / (1024 * 1024);
        $unit = $size < 1024 * 1024 ? 'KB' : 'MB';
        $label = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');

        return $label.' '.$unit;
    }
}
