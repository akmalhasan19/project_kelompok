<?php

use App\Models\Reservation;
use App\Services\Booking\ReservationAttachmentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Storage::fake('attachments');
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    $this->service = app(ReservationAttachmentService::class);
});

/**
 * Reservasi in-memory dengan lampiran tertentu (tanpa menyentuh database).
 *
 * @param  array<string, mixed>  $attributes
 */
function attachmentServiceReservation(array $attributes = []): Reservation
{
    return (new Reservation)->forceFill(array_merge([
        'id' => 123,
        'attachment_path' => 'reservation-attachments/2026-12/01ARZ3NDEKTSV4RRFFQ69G5FAV.pdf',
        'attachment_original_name' => 'surat pengantar.pdf',
        'attachment_mime_type' => 'application/pdf',
        'attachment_size' => 430080,
    ], $attributes));
}

/**
 * Berkas PDF hasil rakitan manual agar nama asli kiriman tidak dinormalisasi
 * `UploadedFile::fake()` (dipakai untuk menguji sanitasi path separator).
 */
function attachmentServiceCraftedPdf(string $originalName): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'lampiran-service-');
    file_put_contents($path, "%PDF-1.4\n".str_repeat("0\n", 1024));

    return new UploadedFile($path, $originalName, 'application/pdf', null, true);
}

test('disk and max size come from the booking attachment configuration', function () {
    expect($this->service->diskName())->toBe('attachments')
        ->and($this->service->maxKb())->toBe(5120);

    Config::set('booking.attachment.disk', 'attachments-archive');
    Config::set('booking.attachment.max_kb', 2048);

    expect($this->service->diskName())->toBe('attachments-archive')
        ->and($this->service->maxKb())->toBe(2048);
});

test('stored files get a server generated ulid name without the client name', function () {
    $stored = $this->service->storeUploadedFile(
        UploadedFile::fake()->create('surat pengantar organisasi.pdf', 100, 'application/pdf')
    );

    expect($stored['attachment_path'])
        ->toMatch('/^reservation-attachments\/2026-12\/[0-9A-Z]{26}\.pdf$/')
        ->and($stored['attachment_path'])->not->toContain('surat')
        ->and($stored['attachment_original_name'])->toBe('surat pengantar organisasi.pdf')
        ->and($stored['attachment_mime_type'])->toBe('application/pdf')
        ->and($stored['attachment_size'])->toBe(102400);

    Storage::disk('attachments')->assertExists($stored['attachment_path']);
});

test('image uploads are detected by their actual mime type', function (string $filename, string $mime, string $extension) {
    $stored = $this->service->storeUploadedFile(UploadedFile::fake()->image($filename, 800, 600));

    expect($stored['attachment_mime_type'])->toBe($mime)
        ->and($stored['attachment_path'])->toEndWith('.'.$extension)
        ->and($stored['attachment_original_name'])->toBe($filename);

    Storage::disk('attachments')->assertExists($stored['attachment_path']);
})->with([
    'jpeg' => ['scan proposal.jpg', 'image/jpeg', 'jpg'],
    'png' => ['scan proposal.png', 'image/png', 'png'],
]);

test('the original name strips quotes and control characters', function () {
    $quoted = $this->service->storeUploadedFile(
        UploadedFile::fake()->create('surat \'pengantar\' "proposal" final.pdf', 10, 'application/pdf')
    );
    $control = $this->service->storeUploadedFile(
        UploadedFile::fake()->create("surat\x07pengantar.pdf", 10, 'application/pdf')
    );

    expect($quoted['attachment_original_name'])->toBe('surat pengantar proposal final.pdf')
        ->and($control['attachment_original_name'])->toBe('suratpengantar.pdf');
});

test('the original name strips directory traversal and windows separators', function () {
    $traversal = attachmentServiceCraftedPdf('../../surat rahasia.pdf');
    $windows = attachmentServiceCraftedPdf('folder\\lampiran\\proposal.pdf');

    try {
        $traversalStored = $this->service->storeUploadedFile($traversal);
        $windowsStored = $this->service->storeUploadedFile($windows);
    } finally {
        @unlink($traversal->getRealPath());
        @unlink($windows->getRealPath());
    }

    expect($traversalStored['attachment_original_name'])->toBe('surat rahasia.pdf')
        ->and($windowsStored['attachment_original_name'])->toBe('proposal.pdf');
});

test('the original name is capped at 180 characters keeping the extension', function () {
    $stored = $this->service->storeUploadedFile(
        UploadedFile::fake()->create(str_repeat('a', 200).'.pdf', 10, 'application/pdf')
    );

    expect(mb_strlen($stored['attachment_original_name']))->toBe(180)
        ->and($stored['attachment_original_name'])->toEndWith('.pdf');
});

test('an original name that sanitizes to nothing falls back to a safe name', function () {
    $stored = $this->service->storeUploadedFile(
        UploadedFile::fake()->create('"', 10, 'application/pdf')
    );

    expect($stored['attachment_original_name'])->toBe('lampiran.pdf');
});

test('deleteFile removes stored attachments inside the prefix only', function () {
    Storage::disk('attachments')->put('reservation-attachments/2026-12/aman.pdf', 'isi');
    Storage::disk('attachments')->put('rahasia.txt', 'isi');

    $this->service->deleteFile('reservation-attachments/2026-12/aman.pdf');
    $this->service->deleteFile('rahasia.txt');
    $this->service->deleteFile('reservation-attachments/../rahasia.txt');
    $this->service->deleteFile('../../rahasia.txt');
    $this->service->deleteFile(null);
    $this->service->deleteFile('');

    Storage::disk('attachments')->assertMissing('reservation-attachments/2026-12/aman.pdf');
    Storage::disk('attachments')->assertExists('rahasia.txt');
});

test('metadata payload is null without an attachment', function () {
    $reservation = attachmentServiceReservation([
        'attachment_path' => null,
        'attachment_original_name' => null,
        'attachment_mime_type' => null,
        'attachment_size' => null,
    ]);

    expect($this->service->metadataPayload($reservation))->toBeNull();
});

test('metadata payload exposes safe metadata and authorized urls only', function () {
    $payload = $this->service->metadataPayload(attachmentServiceReservation());

    expect($payload['name'])->toBe('surat pengantar.pdf')
        ->and($payload['mime_type'])->toBe('application/pdf')
        ->and($payload['size'])->toBe(430080)
        ->and($payload['size_label'])->toBe('420 KB')
        ->and($payload['is_pdf'])->toBeTrue()
        ->and($payload['preview_url'])->toBe(route('bookings.attachment', ['reservation' => 123]))
        ->and($payload['download_url'])->toContain('download=1')
        ->and(array_key_exists('path', $payload))->toBeFalse()
        ->and(array_key_exists('attachment_path', $payload))->toBeFalse();

    expect(json_encode($payload))->not->toContain('reservation-attachments/');
});

test('metadata payload labels sizes and detects non pdf attachments', function (int $size, string $label) {
    $payload = $this->service->metadataPayload(attachmentServiceReservation([
        'attachment_mime_type' => 'image/png',
        'attachment_original_name' => 'scan.png',
        'attachment_path' => 'reservation-attachments/2026-12/01ARZ3NDEKTSV4RRFFQ69G5FAV.png',
        'attachment_size' => $size,
    ]));

    expect($payload['size_label'])->toBe($label)
        ->and($payload['is_pdf'])->toBeFalse();
})->with([
    'bytes' => [512, '512 B'],
    'kilobytes' => [1536, '1.5 KB'],
    'megabytes' => [1572864, '1.5 MB'],
]);
