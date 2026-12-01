<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Menyimpan instan UTC di database dan mengembalikannya dalam timezone aplikasi.
 *
 * Kolom DATETIME tidak menyimpan timezone; tanpa cast ini Carbon akan membaca
 * nilai UTC sebagai waktu lokal.
 *
 * @implements CastsAttributes<CarbonImmutable, mixed>
 */
class UtcDateTime implements CastsAttributes
{
    /**
     * Baca nilai UTC menjadi instan Carbon pada timezone aplikasi.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value, 'UTC')
            ->setTimezone((string) config('app.timezone'));
    }

    /**
     * Simpan instan apa pun sebagai UTC tanpa offset.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse($value)->utc()->format('Y-m-d H:i:s');
    }
}
