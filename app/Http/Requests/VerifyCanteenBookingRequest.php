<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VerifyCanteenBookingRequest extends FormRequest
{
    /**
     * Otorisasi route dijaga middleware `permission:canteen.verify`;
     * kepemilikan kantin diperiksa di controller.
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
            'qr_payload' => ['nullable', 'string', 'max:2048'],
            'manual_code' => ['nullable', 'string', 'max:64'],
            'canteen_id' => ['nullable', 'integer', 'exists:canteens,id'],
        ];
    }

    /**
     * Minimal salah satu input pemindai harus terisi.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('qr_payload') && ! $this->filled('manual_code')) {
                $validator->errors()->add(
                    'qr_payload',
                    'Pindai QR Pass atau masukkan kode reservasi/PIN terlebih dahulu.',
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
            'qr_payload.string' => 'Payload QR tidak valid.',
            'qr_payload.max' => 'Payload QR terlalu panjang.',
            'manual_code.string' => 'Kode reservasi/PIN tidak valid.',
            'manual_code.max' => 'Kode reservasi/PIN maksimal 64 karakter.',
            'canteen_id.exists' => 'Kantin yang dipilih tidak ditemukan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'qr_payload' => $this->filled('qr_payload')
                ? trim((string) $this->input('qr_payload'))
                : null,
            'manual_code' => $this->filled('manual_code')
                ? trim((string) $this->input('manual_code'))
                : null,
        ]);
    }
}
