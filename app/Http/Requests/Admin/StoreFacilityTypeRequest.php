<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreFacilityTypeRequest extends FormRequest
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
            'name' => $this->filled('name') ? trim((string) $this->input('name')) : null,
            'slug' => $this->filled('slug')
                ? trim((string) $this->input('slug'))
                : Str::slug(trim((string) $this->input('name', ''))),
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
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('facility_types', 'slug')->ignore($this->route('facilityType')),
            ],
            'default_buffer_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'default_min_duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'default_max_duration_minutes' => ['required', 'integer', 'gte:default_min_duration_minutes', 'max:1440'],
            'default_min_notice_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'default_max_advance_days' => ['required', 'integer', 'min:1', 'max:365'],
            'default_weekly_quota' => ['required', 'integer', 'min:0', 'max:50'],
            'requires_approval' => ['required', 'boolean'],
            'requires_attachment' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
