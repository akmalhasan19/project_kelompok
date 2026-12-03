<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class StudentEmail implements ValidationRule
{
    /**
     * Domain email kampus yang diizinkan untuk akun CampusSpace.
     */
    public const DOMAIN = '@students.untidar.ac.id';

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_ends_with(strtolower($value), self::DOMAIN)) {
            $fail('Email wajib menggunakan domain '.self::DOMAIN.'.');
        }
    }
}
