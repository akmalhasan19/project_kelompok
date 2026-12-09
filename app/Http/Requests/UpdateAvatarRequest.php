<?php

namespace App\Http\Requests;

use App\Rules\AvatarUpload;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Aturan `mimes` memeriksa MIME type dari isi file, aturan `extensions`
     * memeriksa ekstensi nama file, dan {@see AvatarUpload} menolak nama
     * berekstensi ganda berbahaya serta ekstensi yang tidak cocok dengan isi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096',
                new AvatarUpload,
            ],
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
            'avatar.required' => 'Foto profil wajib dipilih.',
            'avatar.file' => 'Foto profil harus berupa berkas gambar.',
            'avatar.image' => 'Foto profil harus berupa gambar yang valid.',
            'avatar.mimes' => 'Foto profil harus berupa gambar JPG, JPEG, PNG, atau WebP.',
            'avatar.extensions' => 'Ekstensi foto profil harus .jpg, .jpeg, .png, atau .webp.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            'avatar.dimensions' => 'Ukuran foto profil minimal 64x64 piksel dan maksimal 4096x4096 piksel.',
        ];
    }
}
