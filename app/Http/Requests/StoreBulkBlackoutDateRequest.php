<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBulkBlackoutDateRequest extends FormRequest
{
    /**
     * Otorisasi per fasilitas dilakukan di controller setelah scope resolve.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Payload lama tanpa `scope` tetap diperlakukan sebagai `single`.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('scope')) {
            $this->merge(['scope' => 'single']);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scope' => ['required', Rule::in(['single', 'selected', 'building', 'all_managed'])],
            'facility_id' => ['required_if:scope,single', 'exclude_unless:scope,single', 'integer', 'exists:facilities,id'],
            'facility_ids' => ['required_if:scope,selected', 'exclude_unless:scope,selected', 'array', 'min:1'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
            'building_id' => ['required_if:scope,building', 'exclude_unless:scope,building', 'integer', 'exists:buildings,id'],
            'title' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'facility_id.required_if' => 'Fasilitas wajib dipilih.',
            'facility_ids.required_if' => 'Pilih minimal satu fasilitas.',
            'building_id.required_if' => 'Gedung wajib dipilih.',
            'title.required' => 'Judul blackout wajib diisi.',
            'ends_at.after' => 'Waktu selesai blackout harus setelah waktu mulai.',
        ];
    }
}
