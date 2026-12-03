<?php

namespace App\Services\Booking;

use App\Models\Canteen;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Collection;

/**
 * Mengambil jendela slot kantin yang berurutan untuk booking grup.
 */
class ConsecutiveSlotResolver
{
    public const MAX_SLOT_COUNT = 4;

    /**
     * Ambil N slot mulai dari indeks tertentu pada daftar slot yang sudah urut.
     *
     * @param  Collection<int, TimeSlot>  $orderedSlots
     * @return array{slots: array<int, TimeSlot>, reason: string|null}
     */
    public function window(Collection $orderedSlots, int $startIndex, int $slotCount): array
    {
        $count = max(1, min(self::MAX_SLOT_COUNT, $slotCount));

        if ($startIndex < 0 || $startIndex >= $orderedSlots->count()) {
            return ['slots' => [], 'reason' => 'Slot waktu tidak ditemukan.'];
        }

        /** @var array<int, TimeSlot> $window */
        $window = $orderedSlots->slice($startIndex, $count)->values()->all();

        if (count($window) < $count) {
            return ['slots' => [], 'reason' => 'Durasi ini melebihi slot yang tersedia.'];
        }

        for ($index = 1; $index < count($window); $index++) {
            $previousEnd = $window[$index - 1]->end_time;
            $nextStart = $window[$index]->start_time;

            if ($previousEnd === null || $nextStart === null
                || $previousEnd->format('H:i:s') !== $nextStart->format('H:i:s')) {
                return ['slots' => [], 'reason' => 'Slot untuk durasi ini tidak berurutan.'];
            }
        }

        $first = $window[0];
        $first->loadMissing('canteen');
        $canteen = $first->canteen;

        if ($canteen instanceof Canteen && ! $this->withinCanteenHours($canteen, $window)) {
            return ['slots' => [], 'reason' => 'Durasi ini melewati jam operasional kantin.'];
        }

        return ['slots' => $window, 'reason' => null];
    }

    /**
     * Ambil jendela slot mulai dari slot tertentu.
     *
     * @param  Collection<int, TimeSlot>  $orderedSlots
     * @return array{slots: array<int, TimeSlot>, reason: string|null}
     */
    public function fromSlot(Collection $orderedSlots, TimeSlot $slot, int $slotCount): array
    {
        $index = $orderedSlots->search(
            fn (TimeSlot $candidate): bool => (int) $candidate->getKey() === (int) $slot->getKey(),
        );

        if ($index === false) {
            return ['slots' => [], 'reason' => 'Slot waktu tidak tersedia.'];
        }

        return $this->window($orderedSlots, (int) $index, $slotCount);
    }

    /**
     * @param  array<int, TimeSlot>  $window
     */
    private function withinCanteenHours(Canteen $canteen, array $window): bool
    {
        $first = $window[0];
        $last = $window[count($window) - 1];

        if ($canteen->open_time === null || $canteen->close_time === null
            || $first->start_time === null || $last->end_time === null) {
            return true;
        }

        $opens = $canteen->open_time->format('H:i:s');
        $closes = $canteen->close_time->format('H:i:s');
        $start = $first->start_time->format('H:i:s');
        $end = $last->end_time->format('H:i:s');

        if ($closes <= $opens) {
            return $start >= $opens || $end <= $closes;
        }

        return $start >= $opens && $end <= $closes;
    }
}
