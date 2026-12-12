<?php

namespace App\Http\Requests;

use App\Enums\FacilityAmenity;
use App\Models\Facility;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Facility::class) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $merged = [
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
            'name' => $this->filled('name') ? trim((string) $this->input('name')) : null,
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
        ];

        if ($this->has('amenities') && is_array($this->input('amenities'))) {
            $merged['amenities'] = array_values(array_unique(array_map(
                static fn (mixed $item): string => trim((string) $item),
                array_filter(
                    $this->input('amenities'),
                    static fn (mixed $item): bool => is_scalar($item) && trim((string) $item) !== '',
                ),
            )));
        }

        $this->merge($merged);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'facility_type_id' => ['required', 'integer', 'exists:facility_types,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9][A-Z0-9\-]*$/',
                Rule::unique('facilities', 'code')
                    ->where(fn ($query) => $query->where('building_id', $this->input('building_id')))
                    ->ignore($this->route('facility')),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', Rule::enum(FacilityAmenity::class)],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'min_duration_minutes' => ['nullable', 'integer', 'min:15', 'max:1440'],
            'max_duration_minutes' => [
                'nullable',
                'integer',
                'min:15',
                'max:1440',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $minimum = $this->input('min_duration_minutes');

                    if ($value !== null && $minimum !== null && (int) $value < (int) $minimum) {
                        $fail('Durasi maksimum harus lebih besar atau sama dengan durasi minimum.');
                    }
                },
            ],
            'min_notice_hours' => ['nullable', 'integer', 'min:0', 'max:168'],
            'max_advance_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'weekly_quota' => ['nullable', 'integer', 'min:0', 'max:100'],
            'requires_approval' => ['nullable', 'boolean'],
            'requires_attachment' => ['nullable', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
