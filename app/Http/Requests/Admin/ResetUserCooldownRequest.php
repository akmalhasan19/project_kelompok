<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi reset cooldown no-show oleh Admin.
 *
 * Otorisasi tidak ditentukan di sini — gerbang sesungguhnya adalah grup
 * route `role:Admin`; penolakan target Admin dilakukan controller.
 */
class ResetUserCooldownRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.max' => 'Alasan reset maksimal 255 karakter.',
        ];
    }
}
