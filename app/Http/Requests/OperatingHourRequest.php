<?php

namespace App\Http\Requests;

use App\Models\Facility;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OperatingHourRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $facility = $this->route('facility');

        return $facility instanceof Facility
            && ($this->user()?->can('update', $facility) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'is_closed' => ['required', 'boolean'],
            // closes_at <= opens_at diperbolehkan: artinya jam operasional overnight.
            'opens_at' => ['nullable', 'required_unless:is_closed,true', 'date_format:H:i'],
            'closes_at' => ['nullable', 'required_unless:is_closed,true', 'date_format:H:i'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'opens_at.required_unless' => 'Jam buka wajib diisi untuk hari yang tidak tutup.',
            'closes_at.required_unless' => 'Jam tutup wajib diisi untuk hari yang tidak tutup.',
        ];
    }
}
