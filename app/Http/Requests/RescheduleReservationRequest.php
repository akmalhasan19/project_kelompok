<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Services\Availability\RuleResolver;
use App\Services\Booking\BookingSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;
use Throwable;

class RescheduleReservationRequest extends FormRequest
{
    /**
     * Otorisasi detail diperiksa melalui ReservationPolicy di controller.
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
            'service_date' => ['required', 'date_format:Y-m-d'],
            'starts_at' => ['required', 'string'],
            'ends_at' => ['required', 'string'],
            'participant_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'purpose' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'attachment' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:'.((int) config('booking.attachment.max_kb', 5120)),
            ],
            'remove_attachment' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_date.required' => 'Tanggal layanan wajib diisi.',
            'service_date.date_format' => 'Format tanggal layanan harus YYYY-MM-DD.',
            'starts_at.required' => 'Waktu mulai wajib diisi.',
            'ends_at.required' => 'Waktu selesai wajib diisi.',
            'participant_count.required' => 'Jumlah peserta wajib diisi.',
            'participant_count.min' => 'Jumlah peserta minimal 1 orang.',
            'purpose.required' => 'Keperluan wajib diisi.',
            'purpose.max' => 'Keperluan maksimal 255 karakter.',
            'contact_phone.regex' => 'Nomor kontak tidak valid.',
            'attachment.file' => 'Lampiran harus berupa berkas.',
            'attachment.mimes' => 'Format lampiran harus PDF, JPG, atau PNG.',
            'attachment.mimetypes' => 'Format lampiran harus PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal '.((int) config('booking.attachment.max_kb', 5120)).' KB.',
            'remove_attachment.boolean' => 'Opsi hapus lampiran harus berupa nilai benar atau salah.',
        ];
    }

    /**
     * Validasi bentuk jam lokal maupun datetime ISO-8601 serta urutan waktu.
     *
     * Urutan jam lokal tidak diperiksa di sini karena waktu selesai yang
     * lebih kecil diizinkan untuk booking yang melewati tengah malam (EC-02).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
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
                if (! $this->boolean('remove_attachment')) {
                    return;
                }

                if ($this->file('attachment') instanceof UploadedFile) {
                    return;
                }

                $reservation = $this->route('reservation');

                if (! $reservation instanceof Reservation) {
                    return;
                }

                $facility = $reservation->facility;

                if ($facility === null) {
                    return;
                }

                if (app(RuleResolver::class)->forFacility($facility)->requiresAttachment) {
                    $validator->errors()->add('remove_attachment', 'Lampiran dokumen pendukung wajib ada untuk ruangan ini dan tidak dapat dihapus tanpa file pengganti.');
                }
            },
        ];
    }

    /**
     * Pastikan datetime ISO-8601 terurut benar.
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
            'purpose' => $this->trimmedString($this->input('purpose')),
            'contact_name' => $this->trimmedString($this->input('contact_name')),
            'contact_phone' => $this->trimmedString($this->input('contact_phone')),
        ]);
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
}
