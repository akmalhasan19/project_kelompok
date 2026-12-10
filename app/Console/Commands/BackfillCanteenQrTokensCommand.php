<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Console\Command;

class BackfillCanteenQrTokensCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:backfill-canteen-qr';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Isi check_in_token dan check_in_pin reservasi kantin aktif yang masih kosong';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $updated = 0;

        Reservation::query()
            ->whereNotNull('canteen_table_id')
            ->whereIn('status', [ReservationStatus::Approved, ReservationStatus::CheckedIn])
            ->where(function ($query): void {
                $query->whereNull('check_in_token')
                    ->orWhere('check_in_token', '')
                    ->orWhereNull('check_in_pin')
                    ->orWhere('check_in_pin', '');
            })
            ->chunkById(100, function ($reservations) use (&$updated): void {
                foreach ($reservations as $reservation) {
                    if ($reservation->check_in_token === null || $reservation->check_in_token === '') {
                        $reservation->check_in_token = Reservation::generateCheckInToken();
                    }

                    if ($reservation->check_in_pin === null || $reservation->check_in_pin === '') {
                        $reservation->check_in_pin = Reservation::generateCheckInPin();
                    }

                    $reservation->saveQuietly();
                    $updated++;
                }
            });

        $this->info("Selesai. {$updated} reservasi kantin aktif diperbarui dengan token/PIN verifikasi QR.");

        return self::SUCCESS;
    }
}
