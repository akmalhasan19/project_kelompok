<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReservationStatus;
use App\Services\Report\ReportFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validasi filter laporan dan export CSV Admin.
 */
class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('report.viewGlobal');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $statusValues = array_map(
            static fn (ReservationStatus $status): string => $status->value,
            ReservationStatus::cases(),
        );

        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'canteen_id' => ['nullable', 'integer', 'exists:canteens,id'],
            'status' => ['nullable', 'string', Rule::in($statusValues)],
            'resource_type' => ['nullable', 'string', Rule::in(['facility', 'canteen'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'to.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'facility_id.exists' => 'Fasilitas yang dipilih tidak ditemukan.',
            'canteen_id.exists' => 'Kantin yang dipilih tidak ditemukan.',
            'status.in' => 'Status reservasi tidak valid.',
            'resource_type.in' => 'Tipe sumber daya tidak valid.',
        ];
    }

    /**
     * Konversi input tervalidasi menjadi DTO ReportFilter.
     */
    public function toFilter(bool $useDefaultRange = false): ReportFilter
    {
        return ReportFilter::fromArray($this->validated(), $useDefaultRange);
    }
}
