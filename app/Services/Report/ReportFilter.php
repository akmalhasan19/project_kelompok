<?php

namespace App\Services\Report;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter terpusat untuk metrik dashboard, laporan, dan export CSV.
 *
 * Semua query laporan dan export wajib melewati kelas ini agar definisi
 * rentang tanggal, fasilitas, dan status selalu identik.
 */
readonly class ReportFilter
{
    public const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        public ?string $from = null,
        public ?string $to = null,
        public ?int $facilityId = null,
        public ?string $status = null,
        public ?string $resourceType = null,
        public ?int $canteenId = null,
    ) {}

    /**
     * Buat filter dengan rentang default N hari terakhir (inklusif hari ini, WIB).
     */
    public static function lastDays(int $days = 30): self
    {
        $today = CarbonImmutable::now(self::LOCAL_TIMEZONE);
        $start = $today->subDays(max(0, $days - 1));

        return new self(
            from: $start->toDateString(),
            to: $today->toDateString(),
        );
    }

    /**
     * Bangun filter dari array input yang telah tervalidasi.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated, bool $useDefaultRange = false): self
    {
        $from = isset($validated['from']) && $validated['from'] !== '' ? (string) $validated['from'] : null;
        $to = isset($validated['to']) && $validated['to'] !== '' ? (string) $validated['to'] : null;

        if ($useDefaultRange && $from === null && $to === null) {
            $default = self::lastDays(30);
            $from = $default->from;
            $to = $default->to;
        }

        $facilityId = isset($validated['facility_id']) && $validated['facility_id'] !== ''
            ? (int) $validated['facility_id']
            : null;

        $status = isset($validated['status']) && $validated['status'] !== ''
            ? (string) $validated['status']
            : null;

        $resourceType = isset($validated['resource_type']) && $validated['resource_type'] !== ''
            ? (string) $validated['resource_type']
            : null;

        $canteenId = isset($validated['canteen_id']) && $validated['canteen_id'] !== ''
            ? (int) $validated['canteen_id']
            : null;

        return new self(
            from: $from,
            to: $to,
            facilityId: $facilityId,
            status: $status,
            resourceType: $resourceType,
            canteenId: $canteenId,
        );
    }

    /**
     * Terapkan seluruh kondisi filter pada query Reservation.
     *
     * Status `draft` selalu dikecualikan dari laporan operasional kecuali
     * pengguna secara eksplisit memfilter `status = draft`.
     *
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function applyToQuery(Builder $query): Builder
    {
        if ($this->status !== null) {
            $query->where('reservations.status', $this->status);
        } else {
            $query->where('reservations.status', '!=', ReservationStatus::Draft->value);
        }

        if ($this->from !== null) {
            $query->whereDate('reservations.service_date', '>=', $this->from);
        }

        if ($this->to !== null) {
            $query->whereDate('reservations.service_date', '<=', $this->to);
        }

        if ($this->facilityId !== null) {
            $query->where('reservations.facility_id', $this->facilityId);
        }

        if ($this->canteenId !== null) {
            $query->whereHas('canteenTable', function (Builder $tableQuery): void {
                $tableQuery->where('canteen_id', $this->canteenId);
            });
        }

        if ($this->resourceType === 'facility') {
            $query->whereNotNull('reservations.facility_id');
        } elseif ($this->resourceType === 'canteen') {
            $query->whereNotNull('reservations.canteen_table_id');
        }

        return $query;
    }

    /**
     * Label periode yang ramah pembaca untuk UI dan header laporan.
     */
    public function periodLabel(): string
    {
        if ($this->from !== null && $this->to !== null) {
            $fromLabel = CarbonImmutable::parse($this->from, self::LOCAL_TIMEZONE)->format('d M Y');
            $toLabel = CarbonImmutable::parse($this->to, self::LOCAL_TIMEZONE)->format('d M Y');

            return "{$fromLabel} – {$toLabel}";
        }

        if ($this->from !== null) {
            $fromLabel = CarbonImmutable::parse($this->from, self::LOCAL_TIMEZONE)->format('d M Y');

            return "Mulai {$fromLabel}";
        }

        if ($this->to !== null) {
            $toLabel = CarbonImmutable::parse($this->to, self::LOCAL_TIMEZONE)->format('d M Y');

            return "Sampai {$toLabel}";
        }

        return 'Seluruh periode';
    }

    /**
     * Representasi array untuk props Inertia dan query string URL.
     *
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from,
            'to' => $this->to,
            'facility_id' => $this->facilityId,
            'status' => $this->status,
            'resource_type' => $this->resourceType,
            'canteen_id' => $this->canteenId,
        ];
    }
}
