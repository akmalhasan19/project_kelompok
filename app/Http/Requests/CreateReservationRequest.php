<?php

namespace App\Http\Requests;

use App\Models\Facility;
use App\Services\Availability\RuleResolver;
use App\Services\Booking\BookingSchedule;
use App\Services\Booking\ConsecutiveSlotResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

class CreateReservationRequest extends FormRequest
{
    /**
     * Reservasi hanya untuk user terautentikasi.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'resource_type' => ['required', 'string', Rule::in(['interval', 'table_slot'])],
            'resource_id' => ['required', 'integer', 'min:1'],
            'service_date' => ['required', 'date_format:Y-m-d'],
            'starts_at' => ['nullable', 'required_if:resource_type,interval', 'string'],
            'ends_at' => ['nullable', 'required_if:resource_type,interval', 'string'],
            'time_slot_id' => ['nullable', 'required_if:resource_type,table_slot', 'integer', 'min:1'],
            'participant_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'slot_count' => ['nullable', 'integer', 'min:1', 'max:'.ConsecutiveSlotResolver::MAX_SLOT_COUNT],
            'purpose' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'attachment' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:'.((int) config('booking.attachment.max_kb', 5120)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resource_type.required' => 'Tipe resource wajib diisi.',
            'resource_type.in' => 'Tipe resource harus interval atau table_slot.',
            'resource_id.required' => 'Resource wajib dipilih.',
            'service_date.required' => 'Tanggal layanan wajib diisi.',
            'service_date.date_format' => 'Format tanggal layanan harus YYYY-MM-DD.',
            'starts_at.required_if' => 'Waktu mulai wajib diisi untuk booking ruangan.',
            'ends_at.required_if' => 'Waktu selesai wajib diisi untuk booking ruangan.',
            'time_slot_id.required_if' => 'Slot waktu wajib dipilih untuk booking kantin.',
            'participant_count.required' => 'Jumlah peserta wajib diisi.',
            'participant_count.min' => 'Jumlah peserta minimal 1 orang.',
            'slot_count.min' => 'Durasi minimal 1 slot.',
            'slot_count.max' => 'Durasi maksimal '.ConsecutiveSlotResolver::MAX_SLOT_COUNT.' slot.',
            'contact_phone.regex' => 'Nomor kontak tidak valid.',
            'attachment.file' => 'Lampiran harus berupa berkas.',
            'attachment.mimes' => 'Format lampiran harus PDF, JPG, atau PNG.',
            'attachment.mimetypes' => 'Format lampiran harus PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal '.((int) config('booking.attachment.max_kb', 5120)).' KB.',
        ];
    }

    /**
     * Validasi bentuk jam lokal maupun datetime ISO-8601.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('resource_type') !== 'interval') {
                    return;
                }

                foreach (['starts_at', 'ends_at'] as $field) {
                    $value = $this->input($field);

                    if (! is_string($value) || trim($value) === '') {
                        continue;
                    }

                    if (! BookingSchedule::isLocalTime($value) && ! $this->isIsoDateTime($value)) {
                        $validator->errors()->add($field, 'Format waktu harus HH:MM atau tanggal ISO-8601.');
                    }
                }

                $this->validateIsoOrdering($validator);
            },
            function (Validator $validator): void {
                $hasAttachment = $this->file('attachment') instanceof UploadedFile;

                if ($this->input('resource_type') === 'table_slot') {
                    if ($hasAttachment) {
                        $validator->errors()->add('attachment', 'Lampiran dokumen pendukung hanya dapat diunggah untuk reservasi ruangan.');
                    }

                    return;
                }

                if ($this->input('resource_type') !== 'interval' || $hasAttachment) {
                    return;
                }

                if ($validator->errors()->hasAny(['resource_type', 'resource_id'])) {
                    return;
                }

                $facility = Facility::query()->find($this->input('resource_id'));

                if ($facility === null) {
                    return;
                }

                if (app(RuleResolver::class)->forFacility($facility)->requiresAttachment) {
                    $validator->errors()->add('attachment', 'Lampiran dokumen pendukung (surat pengantar/proposal) wajib diunggah untuk ruangan ini.');
                }
            },
        ];
    }

    /**
     * Pastikan datetime ISO-8601 terurut benar.
     *
     * Urutan jam lokal tidak diperiksa di sini karena waktu selesai yang
     * lebih kecil diizinkan untuk booking yang melewati tengah malam (EC-02).
     */
    private function validateIsoOrdering(Validator $validator): void
    {
        $startsAt = $this->input('starts_at');
        $endsAt = $this->input('ends_at');

        if (! is_string($startsAt) || ! is_string($endsAt)) {
            return;
        }

        if (BookingSchedule::isLocalTime($startsAt) || BookingSchedule::isLocalTime($endsAt)) {
            return;
        }

        try {
            $start = CarbonImmutable::parse(trim($startsAt));
            $end = CarbonImmutable::parse(trim($endsAt));
        } catch (Throwable) {
            return;
        }

        if ($end->lessThanOrEqualTo($start)) {
            $validator->errors()->add('ends_at', 'Waktu selesai harus setelah waktu mulai.');
        }
    }

    /**
     * Normalisasi tanggal dan angka sebelum validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'participant_count' => (int) $this->input('participant_count', 1),
            'slot_count' => (int) $this->input('slot_count', 1),
            'purpose' => $this->trimmedString($this->input('purpose')),
            'contact_name' => $this->trimmedString($this->input('contact_name')),
            'contact_phone' => $this->trimmedString($this->input('contact_phone')),
        ]);
    }

    /**
     * Apakah nilai merupakan datetime ISO-8601 yang dapat diparse.
     */
    private function isIsoDateTime(string $value): bool
    {
        try {
            CarbonImmutable::parse(trim($value));

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * String tanpa spasi yang tidak kosong, selain itu null.
     */
    private function trimmedString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
