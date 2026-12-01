<?php

namespace Database\Seeders;

use App\Models\Canteen;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CanteenSeeder extends Seeder
{
    /**
     * Seed kantin demo beserta meja dan slot tetapnya.
     */
    public function run(): void
    {
        $this->seedCanteen(
            attributes: [
                'code' => 'KNT-BERKAH',
                'name' => 'Kantin Berkah',
                'location' => 'Gedung C, Lantai 1',
                'open_time' => '10:00',
                'close_time' => '15:00',
                'no_show_grace_minutes' => 15,
                'auto_release_before_minutes' => 10,
            ],
            tables: [
                ['code' => 'M-01', 'seat_count' => 2, 'zone' => 'Dekat Jendela'],
                ['code' => 'M-02', 'seat_count' => 4, 'zone' => 'Dekat Jendela'],
                ['code' => 'M-03', 'seat_count' => 4, 'zone' => 'Tengah'],
                ['code' => 'M-04', 'seat_count' => 6, 'zone' => 'Tengah'],
                ['code' => 'M-05', 'seat_count' => 2, 'zone' => 'Dekat Pintu'],
                ['code' => 'M-06', 'seat_count' => 6, 'zone' => 'Dekat Pintu'],
                ['code' => 'M-07', 'seat_count' => 4, 'zone' => 'Outdoor'],
                ['code' => 'M-08', 'seat_count' => 2, 'zone' => 'Outdoor'],
            ],
            slotStart: '11:00',
            slotEnd: '13:30',
        );

        $this->seedCanteen(
            attributes: [
                'code' => 'KNT-PUPUTAN',
                'name' => 'Kantin Puputan',
                'location' => 'Gedung B, Area Taman',
                'open_time' => '09:00',
                'close_time' => '14:00',
                'no_show_grace_minutes' => 10,
                'auto_release_before_minutes' => 0,
            ],
            tables: [
                ['code' => 'P-01', 'seat_count' => 2, 'zone' => 'Taman'],
                ['code' => 'P-02', 'seat_count' => 4, 'zone' => 'Taman'],
                ['code' => 'P-03', 'seat_count' => 6, 'zone' => 'Teras'],
                ['code' => 'P-04', 'seat_count' => 4, 'zone' => 'Teras'],
            ],
            slotStart: '10:00',
            slotEnd: '14:00',
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{code: string, seat_count: int, zone: string}>  $tables
     */
    private function seedCanteen(
        array $attributes,
        array $tables,
        string $slotStart,
        string $slotEnd,
    ): void {
        $canteen = Canteen::updateOrCreate(
            ['code' => $attributes['code']],
            [...$attributes, 'is_active' => true],
        );

        foreach ($tables as $table) {
            $canteen->tables()->updateOrCreate(
                ['code' => $table['code']],
                [...$table, 'is_active' => true],
            );
        }

        $cursor = Carbon::createFromFormat('H:i', $slotStart);
        $closing = Carbon::createFromFormat('H:i', $slotEnd);
        $sortOrder = 0;

        while ($cursor->lt($closing)) {
            $slotEndTime = $cursor->copy()->addMinutes(30);

            if ($slotEndTime->gt($closing)) {
                $slotEndTime = $closing->copy();
            }

            $canteen->timeSlots()->updateOrCreate(
                [
                    'start_time' => $cursor->format('H:i:s'),
                    'end_time' => $slotEndTime->format('H:i:s'),
                ],
                [
                    'label' => $cursor->format('H:i').'–'.$slotEndTime->format('H:i'),
                    'sort_order' => $sortOrder,
                ],
            );

            $cursor = $slotEndTime;
            $sortOrder++;
        }
    }
}
