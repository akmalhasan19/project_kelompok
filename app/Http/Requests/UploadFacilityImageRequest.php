<?php

namespace App\Http\Requests;

use App\Models\Facility;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadFacilityImageRequest extends FormRequest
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
            // Hanya JPEG/PNG/WebP asli, maksimal 2 MB, dan minimal 400x300 px.
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=400,min_height=300',
            ],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'is_cover' => ['sometimes', 'boolean'],
        ];
    }
}
