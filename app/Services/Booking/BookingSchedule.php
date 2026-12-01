<?php

namespace App\Services\Booking;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use Throwable;

/**
 * Interval booking yang sudah dinormalisasi menjadi instan UTC.
 *
 * Dua bentuk input waktu diterima:
 * - jam lokal `H:i` atau `H:i:s` yang digabung dengan tanggal layanan
 * - datetime ISO-8601 yang sudah membawa offset, misalnya
 *   `2026-12-10T10:00:00+07:00`
 *
 * Semua tanggal layanan memakai aturan lokal Asia/Jakarta, sedangkan
 * `starts_at` dan `ends_at` disimpan sebagai instan UTC (BR-15).
 */
final class BookingSchedule
{
    private function __construct(
        public readonly CarbonImmutable $startsAt,
        public readonly CarbonImmutable $endsAt,
        public readonly string $serviceDate,
    ) {}

    /**
     * Normalisasi input tanggal booking menjadi interval UTC.
     *
     * `ends_at` berupa jam lokal yang nilainya tidak lebih besar daripada
     * `starts_at` dianggap melewati tengah malam dan digeser keesokan hari
     * (EC-02).
     *
     * @throws InvalidArgumentException
     */
    public static function fromInput(
        string $serviceDate,
        string|CarbonInterface $startsAt,
        string|CarbonInterface $endsAt,
        ?string $timezone = null,
    ): self {
        $timezone ??= (string) config('app.timezone');

        try {
            $day = CarbonImmutable::parse($serviceDate, $timezone)->startOfDay();
        } catch (Throwable) {
            throw new InvalidArgumentException('Tanggal layanan tidak valid.');
        }

        $start = self::resolveInstant($startsAt, $day, $timezone);
        $end = self::resolveInstant($endsAt, $day, $timezone);

        if (! self::isLocalTime($startsAt)
            && ! $start->setTimezone($timezone)->isSameDay($day)) {
            throw new InvalidArgumentException('Tanggal layanan harus sama dengan tanggal waktu mulai.');
        }

        if (self::isLocalTime($endsAt) && $end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return new self(
            startsAt: $start->utc(),
            endsAt: $end->utc(),
            serviceDate: $day->toDateString(),
        );
    }

    /**
     * Apakah input berupa jam lokal tanpa tanggal.
     */
    public static function isLocalTime(string|CarbonInterface $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        return preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', trim($value)) === 1;
    }

    /**
     * Ubah satu input waktu menjadi instan pada timezone aplikasi.
     */
    private static function resolveInstant(
        string|CarbonInterface $value,
        CarbonImmutable $day,
        string $timezone,
    ): CarbonImmutable {
        if ($value instanceof CarbonInterface) {
            return CarbonImmutable::instance($value)->setTimezone($timezone);
        }

        $value = trim($value);

        if (self::isLocalTime($value)) {
            [$hour, $minute, $second] = array_pad(array_map('intval', explode(':', $value)), 3, 0);

            return $day->setTime($hour, $minute, $second);
        }

        try {
            return CarbonImmutable::parse($value, $timezone)->setTimezone($timezone);
        } catch (Throwable) {
            throw new InvalidArgumentException('Format waktu booking tidak valid.');
        }
    }
}
