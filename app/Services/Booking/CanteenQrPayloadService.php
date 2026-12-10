<?php

namespace App\Services\Booking;

use App\Models\Reservation;
use InvalidArgumentException;

/**
 * Pembuat dan validator payload QR verifikasi booking kantin.
 *
 * Format payload ringkas: `CSQR1.<check_in_token>.<signature>`.
 * Signature adalah HMAC-SHA256 atas `CSQR1.<check_in_token>` memakai
 * `config('app.key')`, dipotong 16 karakter hex. Dengan begitu QR tidak dapat
 * dipalsukan hanya dari token yang terlihat, karena penyerang tetap butuh
 * APP_KEY untuk menghitung signature yang sah.
 */
class CanteenQrPayloadService
{
    public const PREFIX = 'CSQR1';

    public const SIGNATURE_LENGTH = 16;

    private const TOKEN_PATTERN = '/^[0-9a-f]{64}$/';

    private const SIGNATURE_PATTERN = '/^[0-9a-f]{16}$/';

    private const CODE_PATTERN = '/^RSV-\d{6}-[A-Z0-9]{5}$/';

    private const PIN_PATTERN = '/^[A-HJ-NP-Z2-9]{6}$/';

    /**
     * Bangun payload QR bertanda tangan untuk reservasi meja kantin.
     *
     * @throws InvalidArgumentException
     */
    public function buildPayload(Reservation $reservation): string
    {
        if ($reservation->canteen_table_id === null) {
            throw new InvalidArgumentException('Payload QR hanya berlaku untuk reservasi meja kantin.');
        }

        $token = (string) $reservation->check_in_token;

        if ($token === '') {
            throw new InvalidArgumentException('Reservasi kantin belum memiliki token verifikasi.');
        }

        return self::PREFIX.'.'.$token.'.'.$this->signature($token);
    }

    /**
     * Klasifikasi input pemindai menjadi QR bertanda tangan, kode reservasi,
     * atau PIN manual.
     *
     * Input URL scanner (`https://.../canteen/scanner?qr=...`) diekstrak lebih
     * dulu sehingga kamera HP biasa dapat langsung membuka halaman scanner.
     * Kode manual dan PIN dinormalisasi menjadi huruf kapital tanpa spasi tepi.
     *
     * @return array{type: string, token: string|null, code: string|null, pin: string|null, is_signed: bool, error: string|null}
     */
    public function parseAndValidate(string $rawInput): array
    {
        $input = trim($rawInput);

        if ($input === '') {
            return $this->invalid('empty_input');
        }

        if ($this->looksLikeUrl($input)) {
            $qr = $this->extractQrParameter($input);

            if ($qr === null) {
                return $this->invalid('missing_qr_parameter');
            }

            if ($this->looksLikeUrl($qr)) {
                return $this->invalid('nested_url');
            }

            return $this->parseCompactInput($qr);
        }

        return $this->parseCompactInput($input);
    }

    /**
     * Signature HMAC-SHA256 (16 karakter hex) untuk sebuah token.
     */
    private function signature(string $token): string
    {
        return substr(
            hash_hmac('sha256', self::PREFIX.'.'.$token, $this->signingKey()),
            0,
            self::SIGNATURE_LENGTH,
        );
    }

    /**
     * @return array{type: string, token: string|null, code: string|null, pin: string|null, is_signed: bool, error: string|null}
     */
    private function parseCompactInput(string $input): array
    {
        if (str_contains($input, '.')) {
            return $this->parseSignedPayload($input);
        }

        return $this->parseManualInput($input);
    }

    /**
     * @return array{type: string, token: string|null, code: string|null, pin: string|null, is_signed: bool, error: string|null}
     */
    private function parseSignedPayload(string $payload): array
    {
        $parts = explode('.', $payload);

        if (count($parts) !== 3 || strtoupper($parts[0]) !== self::PREFIX) {
            return $this->invalid('malformed_payload');
        }

        [, $token, $providedSignature] = $parts;

        if (preg_match(self::TOKEN_PATTERN, $token) !== 1
            || preg_match(self::SIGNATURE_PATTERN, $providedSignature) !== 1) {
            return $this->invalid('malformed_payload');
        }

        if (! hash_equals($this->signature($token), $providedSignature)) {
            return $this->invalid('invalid_signature');
        }

        return [
            'type' => 'qr',
            'token' => $token,
            'code' => null,
            'pin' => null,
            'is_signed' => true,
            'error' => null,
        ];
    }

    /**
     * @return array{type: string, token: string|null, code: string|null, pin: string|null, is_signed: bool, error: string|null}
     */
    private function parseManualInput(string $input): array
    {
        $normalized = strtoupper($input);

        if (preg_match(self::CODE_PATTERN, $normalized) === 1) {
            return $this->manual('code', $normalized);
        }

        if (preg_match(self::PIN_PATTERN, $normalized) === 1) {
            return $this->manual('pin', $normalized);
        }

        return $this->invalid('unrecognized_format');
    }

    /**
     * @return array{type: string, token: string|null, code: string|null, pin: string|null, is_signed: bool, error: string|null}
     */
    private function manual(string $type, string $value): array
    {
        return [
            'type' => $type,
            'token' => null,
            'code' => $type === 'code' ? $value : null,
            'pin' => $type === 'pin' ? $value : null,
            'is_signed' => false,
            'error' => null,
        ];
    }

    /**
     * @return array{type: string, token: string|null, code: string|null, pin: string|null, is_signed: bool, error: string|null}
     */
    private function invalid(string $error): array
    {
        return [
            'type' => 'invalid',
            'token' => null,
            'code' => null,
            'pin' => null,
            'is_signed' => false,
            'error' => $error,
        ];
    }

    /**
     * Apakah input berupa URL absolut, path relatif, atau memuat query `?qr=`.
     */
    private function looksLikeUrl(string $input): bool
    {
        return preg_match('#^https?://#i', $input) === 1
            || str_starts_with($input, '/')
            || str_contains($input, '?qr=');
    }

    /**
     * Ambil parameter `qr` dari URL scanner.
     */
    private function extractQrParameter(string $input): ?string
    {
        $query = parse_url($input, PHP_URL_QUERY);

        if (! is_string($query) || $query === '') {
            return null;
        }

        parse_str($query, $parameters);
        $qr = $parameters['qr'] ?? null;

        if (! is_string($qr) || trim($qr) === '') {
            return null;
        }

        return trim($qr);
    }

    /**
     * Material kunci HMAC dari `config('app.key')`, mendukung format base64.
     */
    private function signingKey(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $key;
    }
}
