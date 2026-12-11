<?php

namespace App\Http\Requests;

use App\Services\Booking\ConsecutiveSlotResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AvailabilityRequest extends FormRequest
{
    /**
     * Endpoint ketersediaan dapat diakses publik.
     */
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
            'resource_type' => ['required', 'string', Rule::in(['interval', 'table_slot', 'canteen'])],
            'resource_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date_format:Y-m-d'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'slot_count' => ['nullable', 'integer', 'min:1', 'max:'.ConsecutiveSlotResolver::MAX_SLOT_COUNT],
            'ignore_reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resource_type.required' => 'Tipe resource wajib diisi.',
            'resource_type.in' => 'Tipe resource harus interval, table_slot, atau canteen.',
            'resource_id.required' => 'Resource wajib dipilih.',
            'resource_id.exists' => 'Resource tidak ditemukan.',
            'date.required' => 'Tanggal layanan wajib diisi.',
            'date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'participants.min' => 'Jumlah peserta minimal 1 orang.',
            'slot_count.min' => 'Durasi minimal 1 slot.',
            'slot_count.max' => 'Durasi maksimal '.ConsecutiveSlotResolver::MAX_SLOT_COUNT.' slot.',
            'ignore_reservation_id.integer' => 'ID reservasi yang diabaikan harus berupa angka.',
            'ignore_reservation_id.exists' => 'Reservasi yang diabaikan tidak ditemukan.',
        ];
    }
}
