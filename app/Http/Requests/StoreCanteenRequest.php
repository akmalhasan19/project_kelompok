<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCanteenRequest extends FormRequest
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
            'name' => $this->filled('name') ? trim((string) $this->input('name')) : null,
            'location' => $this->filled('location') ? trim((string) $this->input('location')) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9][A-Z0-9\-]*$/',
                Rule::unique('canteens', 'code')->ignore($this->route('canteen')),
            ],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i', 'after:open_time'],
            'no_show_grace_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'auto_release_before_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'staff_ids' => ['sometimes', 'array'],
            'staff_ids.*' => [
                'integer',
                Rule::exists('users', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $isCanteenStaff = User::query()
                        ->role('CanteenStaff')
                        ->whereKey($value)
                        ->exists();

                    if (! $isCanteenStaff) {
                        $fail('Pengguna yang dipilih bukan penjaga kantin.');
                    }
                },
            ],
        ];
    }
}
