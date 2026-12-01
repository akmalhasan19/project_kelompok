<?php

namespace App\Services\Availability;

/**
 * Kontrak perhitungan ketersediaan per tipe resource.
 */
interface AvailabilityStrategy
{
    /**
     * Evaluasi satu percobaan booking pada konteks yang diberikan.
     *
     * @return array{available: bool, reason: string|null}
     */
    public function evaluate(AvailabilityContext $context): array;

    /**
     * Apakah percobaan booking pada konteks tersedia.
     */
    public function isAvailable(AvailabilityContext $context): bool;

    /**
     * Alasan pertama mengapa booking tidak tersedia, atau null bila tersedia.
     */
    public function explainUnavailable(AvailabilityContext $context): ?string;

    /**
     * Daftar slot ternormalisasi untuk tanggal layanan pada konteks.
     *
     * @return array<int, array{
     *     start: string,
     *     end: string,
     *     local_start: string,
     *     local_end: string,
     *     available: bool,
     *     reason: string|null
     * }>
     */
    public function availability(AvailabilityContext $context): array;
}
