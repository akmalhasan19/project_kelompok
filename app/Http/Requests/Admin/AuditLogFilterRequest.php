<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validasi filter halaman Audit Log Explorer Admin.
 */
class AuditLogFilterRequest extends FormRequest
{
    /**
     * Tipe resource yang dapat difilter (nama kelas pendek model).
     *
     * @var list<string>
     */
    public const AUDITABLE_TYPES = [
        'Reservation',
        'BlackoutDate',
        'User',
        'Facility',
        'Canteen',
    ];

    public function authorize(): bool
    {
        return Gate::allows('audit.view');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['nullable', 'string', 'max:80'],
            'auditable_type' => ['nullable', 'string', Rule::in(self::AUDITABLE_TYPES)],
            'actor' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.max' => 'Nama aksi terlalu panjang (maksimal 80 karakter).',
            'auditable_type.in' => 'Tipe resource tidak dikenal.',
            'actor.max' => 'Nama aktor terlalu panjang (maksimal 100 karakter).',
            'from.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'to.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'q.max' => 'Kata kunci terlalu panjang (maksimal 100 karakter).',
        ];
    }
}
