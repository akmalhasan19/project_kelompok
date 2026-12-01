<?php

namespace App\Http\Requests;

use App\Models\Canteen;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCanteenTableRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-system') ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
            'zone' => $this->filled('zone') ? trim((string) $this->input('zone')) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $canteen = $this->route('canteen');
        $canteenId = $canteen instanceof Canteen ? $canteen->getKey() : null;

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9][A-Z0-9\-]*$/',
                Rule::unique('canteen_tables', 'code')
                    ->where(fn ($query) => $query->where('canteen_id', $canteenId))
                    ->ignore($this->route('table')),
            ],
            // Kapasitas kursi harus bilangan bulat positif.
            'seat_count' => ['required', 'integer', 'min:1', 'max:50'],
            'zone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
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
            'seat_count.min' => 'Jumlah kursi meja minimal 1.',
            'seat_count.max' => 'Jumlah kursi meja maksimal 50.',
        ];
    }
}
