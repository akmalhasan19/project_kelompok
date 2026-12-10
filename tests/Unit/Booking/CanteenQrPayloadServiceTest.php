<?php

use App\Models\Reservation;
use App\Services\Booking\CanteenQrPayloadService;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Reservasi kantin in-memory dengan token tertentu (tanpa menyentuh database).
 */
function qrPayloadReservation(?string $token = null): Reservation
{
    return new Reservation([
        'canteen_table_id' => 1,
        'check_in_token' => $token ?? str_repeat('a', 64),
    ]);
}

/**
 * Resolusi service dari container agar konfigurasi app.key aktif.
 */
function canteenQrPayloadService(): CanteenQrPayloadService
{
    return app(CanteenQrPayloadService::class);
}

test('builds a signed payload in the documented format', function () {
    $payload = canteenQrPayloadService()->buildPayload(qrPayloadReservation());

    expect($payload)->toMatch('/^CSQR1\.[0-9a-f]{64}\.[0-9a-f]{16}$/');
});

test('round-trips the token through parseAndValidate', function () {
    $reservation = qrPayloadReservation(str_repeat('b', 64));

    $parsed = canteenQrPayloadService()->parseAndValidate(canteenQrPayloadService()->buildPayload($reservation));

    expect($parsed['type'])->toBe('qr')
        ->and($parsed['token'])->toBe(str_repeat('b', 64))
        ->and($parsed['is_signed'])->toBeTrue()
        ->and($parsed['error'])->toBeNull();
});

test('rejects a payload whose token was altered by a single character', function () {
    $token = str_repeat('a', 64);
    $payload = canteenQrPayloadService()->buildPayload(qrPayloadReservation($token));
    $alteredToken = 'b'.substr($token, 1);
    $tampered = str_replace($token, $alteredToken, $payload);

    $parsed = canteenQrPayloadService()->parseAndValidate($tampered);

    expect($parsed['type'])->toBe('invalid')
        ->and($parsed['error'])->toBe('invalid_signature');
});

test('rejects a payload whose signature was tampered with', function () {
    $payload = canteenQrPayloadService()->buildPayload(qrPayloadReservation());
    $tampered = substr($payload, 0, -1).($payload[strlen($payload) - 1] === 'a' ? 'b' : 'a');

    $parsed = canteenQrPayloadService()->parseAndValidate($tampered);

    expect($parsed['type'])->toBe('invalid')
        ->and($parsed['error'])->toBe('invalid_signature');
});

test('rejects malformed signed payloads', function (string $payload) {
    $parsed = canteenQrPayloadService()->parseAndValidate($payload);

    expect($parsed['type'])->toBe('invalid')
        ->and($parsed['error'])->toBe('malformed_payload');
})->with([
    'wrong prefix' => 'CSQR2.'.str_repeat('a', 64).'.'.str_repeat('b', 16),
    'missing signature' => 'CSQR1.'.str_repeat('a', 64),
    'short token' => 'CSQR1.abc.'.str_repeat('b', 16),
    'short signature' => 'CSQR1.'.str_repeat('a', 64).'.abc',
    'too many segments' => 'CSQR1.'.str_repeat('a', 64).'.'.str_repeat('b', 16).'.extra',
]);

test('extracts the signed payload from a scanner url', function () {
    $payload = canteenQrPayloadService()->buildPayload(qrPayloadReservation());

    $parsed = canteenQrPayloadService()->parseAndValidate(
        'https://campusspace.test/canteen/scanner?qr='.urlencode($payload),
    );

    expect($parsed['type'])->toBe('qr')
        ->and($parsed['token'])->toBe(str_repeat('a', 64));
});

test('rejects scanner urls without a qr parameter', function () {
    $parsed = canteenQrPayloadService()->parseAndValidate('https://campusspace.test/canteen/scanner?foo=bar');

    expect($parsed['type'])->toBe('invalid')
        ->and($parsed['error'])->toBe('missing_qr_parameter');
});

test('rejects scanner urls containing a nested url in the qr parameter', function () {
    $parsed = canteenQrPayloadService()->parseAndValidate(
        'https://campusspace.test/canteen/scanner?qr='.urlencode('https://evil.test/scanner?qr=abc'),
    );

    expect($parsed['type'])->toBe('invalid')
        ->and($parsed['error'])->toBe('nested_url');
});

test('normalizes manual reservation codes', function () {
    $parsed = canteenQrPayloadService()->parseAndValidate('  rsv-261204-a1b2c  ');

    expect($parsed['type'])->toBe('code')
        ->and($parsed['code'])->toBe('RSV-261204-A1B2C')
        ->and($parsed['is_signed'])->toBeFalse();
});

test('normalizes manual pins', function () {
    $parsed = canteenQrPayloadService()->parseAndValidate(' ab2cde ');

    expect($parsed['type'])->toBe('pin')
        ->and($parsed['pin'])->toBe('AB2CDE');
});

test('rejects pins containing ambiguous characters', function () {
    $parsed = canteenQrPayloadService()->parseAndValidate('AB0CDE');

    expect($parsed['type'])->toBe('invalid')
        ->and($parsed['error'])->toBe('unrecognized_format');
});

test('rejects empty and unknown input', function (string $input, string $error) {
    $parsed = canteenQrPayloadService()->parseAndValidate($input);

    expect($parsed['type'])->toBe('invalid')
        ->and($parsed['error'])->toBe($error);
})->with([
    'empty' => ['   ', 'empty_input'],
    'garbage' => ['halo dunia', 'unrecognized_format'],
]);

test('refuses to build a payload for room reservations', function () {
    $reservation = new Reservation([
        'facility_id' => 1,
        'check_in_token' => str_repeat('a', 64),
    ]);

    expect(fn () => canteenQrPayloadService()->buildPayload($reservation))
        ->toThrow(InvalidArgumentException::class);
});

test('refuses to build a payload without a token', function () {
    $reservation = new Reservation(['canteen_table_id' => 1]);

    expect(fn () => canteenQrPayloadService()->buildPayload($reservation))
        ->toThrow(InvalidArgumentException::class);
});
