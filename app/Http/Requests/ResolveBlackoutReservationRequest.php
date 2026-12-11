<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ResolveBlackoutReservationRequest extends FormRequest
{
    /**
     * Otorisasi dilakukan di controller lewat Gate `manageCalendar` dan
     * `resolveBlackoutImpact`.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Alasan opsional; service memakai alasan bawaan bila kosong.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
