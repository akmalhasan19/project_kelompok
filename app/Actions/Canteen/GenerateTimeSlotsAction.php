<?php

namespace App\Actions\Canteen;

use App\Models\Canteen;
use App\Models\TimeSlot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GenerateTimeSlotsAction
{
    public const DEFAULT_DURATION_MINUTES = 30;

    /**
     * Buat slot harian dari jam buka/tutup kantin tanpa membuat duplikat.
     *
     * Slot adalah template harian; rentang tanggal dipakai sebagai konteks
     * operasional pemanggilan (command/form) dan tidak mengubah baris slot.
     *
     * @return array{created: int, existing: int, from: string, to: string}
     */
    public function handle(
        Canteen $canteen,
        Carbon $from,
        Carbon $to,
        int $durationMinutes = self::DEFAULT_DURATION_MINUTES,
    ): array {
        if ($to->lessThan($from)) {
            throw new InvalidArgumentException('Tanggal akhir harus setelah tanggal mulai.');
        }

        if ($durationMinutes < 15 || $durationMinutes > 240) {
            throw new InvalidArgumentException('Durasi slot harus antara 15 dan 240 menit.');
        }

        $opening = $canteen->open_time;
        $closing = $canteen->close_time;

        if ($opening === null || $closing === null) {
            throw new InvalidArgumentException('Jam operasional kantin belum lengkap.');
        }

        $cursor = Carbon::createFromTime($opening->hour, $opening->minute);
        $closingAt = Carbon::createFromTime($closing->hour, $closing->minute);

        if ($closingAt->lessThanOrEqualTo($cursor)) {
            throw new InvalidArgumentException('Jam tutup kantin harus setelah jam buka.');
        }

        $ranges = [];

        while ($cursor->lt($closingAt)) {
            $slotEnd = $cursor->copy()->addMinutes($durationMinutes);

            if ($slotEnd->gt($closingAt)) {
                $slotEnd = $closingAt->copy();
            }

            $ranges[] = [
                'start' => $cursor->format('H:i:s'),
                'end' => $slotEnd->format('H:i:s'),
                'label' => $cursor->format('H:i').'–'.$slotEnd->format('H:i'),
            ];

            $cursor = $slotEnd;
        }

        $created = 0;
        $existing = 0;

        DB::transaction(function () use ($canteen, $ranges, &$created, &$existing): void {
            foreach ($ranges as $sortOrder => $range) {
                /** @var TimeSlot $slot */
                $slot = $canteen->timeSlots()->updateOrCreate(
                    [
                        'start_time' => $range['start'],
                        'end_time' => $range['end'],
                    ],
                    [
                        'label' => $range['label'],
                        'sort_order' => $sortOrder,
                    ],
                );

                if ($slot->wasRecentlyCreated) {
                    $created++;
                } else {
                    $existing++;
                }
            }
        });

        return [
            'created' => $created,
            'existing' => $existing,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ];
    }
}
