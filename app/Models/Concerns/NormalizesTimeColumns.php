<?php

namespace App\Models\Concerns;

use Carbon\Carbon;
use DateTimeInterface;

trait NormalizesTimeColumns
{
    /**
     * Normalisasi nilai menjadi format kolom TIME (`H:i:s`).
     */
    protected static function normalizeTimeValue(string|DateTimeInterface|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('H:i:s');
        }

        return strlen($value) === 5 ? $value.':00' : $value;
    }
}
