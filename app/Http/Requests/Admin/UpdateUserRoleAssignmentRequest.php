<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi perubahan role dan penugasan manager oleh Admin.
 *
 * Otorisasi tidak ditentukan di sini — gerbang sesungguhnya adalah grup
 * route `role:Admin`, mengikuti pola request admin lain.
 */
class UpdateUserRoleAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', 'in:User,Manager,CanteenStaff'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role tidak dikenal atau tidak dapat diberikan lewat halaman ini.',
            'facility_ids.array' => 'Daftar fasilitas harus berupa daftar pilihan.',
            'facility_ids.*.integer' => 'Fasilitas terpilih tidak valid.',
            'facility_ids.*.exists' => 'Fasilitas terpilih tidak ditemukan.',
        ];
    }
}
