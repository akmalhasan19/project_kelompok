<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ConfirmCanteenCheckInRequest extends FormRequest
{
    /**
     * Otorisasi check-in dilakukan lewat `ReservationPolicy::checkIn`
     * di controller setelah reservasi ditemukan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
            'check_in_token' => ['nullable', 'string', 'max:64'],
            'method' => ['required', 'string', Rule::in(['qr_scan', 'manual_code', 'kiosk'])],
            'canteen_id' => ['nullable', 'integer', 'exists:canteens,id'],
        ];
    }

    /**
     * Minimal salah satu identitas reservasi harus dikirim.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('reservation_id') && ! $this->filled('check_in_token')) {
                $validator->errors()->add(
                    'reservation_id',
                    'Sertakan ID atau token reservasi yang akan di-check-in.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reservation_id.exists' => 'Reservasi tidak ditemukan.',
            'check_in_token.max' => 'Token check-in tidak valid.',
            'method.required' => 'Metode check-in wajib diisi.',
            'method.in' => 'Metode check-in harus qr_scan, manual_code, atau kiosk.',
            'canteen_id.exists' => 'Kantin yang dipilih tidak ditemukan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'check_in_token' => $this->filled('check_in_token')
                ? trim((string) $this->input('check_in_token'))
                : null,
            'method' => $this->filled('method')
                ? strtolower(trim((string) $this->input('method')))
                : null,
        ]);
    }
}
