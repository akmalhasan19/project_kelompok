<?php

namespace App\Console\Commands;

use App\Actions\Canteen\GenerateTimeSlotsAction;
use App\Models\Canteen;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class GenerateCanteenSlotsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'canteen:generate-slots
        {--canteen= : Kode atau ID kantin (kosong berarti semua kantin aktif)}
        {--from= : Tanggal mulai (Y-m-d)}
        {--to= : Tanggal akhir (Y-m-d)}
        {--duration=30 : Durasi slot dalam menit}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate slot waktu tetap kantin tanpa membuat duplikat';

    /**
     * Execute the console command.
     */
    public function handle(GenerateTimeSlotsAction $action): int
    {
        $from = $this->option('from') !== null
            ? Carbon::parse((string) $this->option('from'))->startOfDay()
            : Carbon::today();

        $to = $this->option('to') !== null
            ? Carbon::parse((string) $this->option('to'))->startOfDay()
            : Carbon::today()->addDays(30);

        $duration = (int) $this->option('duration');

        if ($to->lessThan($from)) {
            $this->error('Tanggal akhir tidak boleh sebelum tanggal mulai.');

            return self::FAILURE;
        }

        if ($duration < 15 || $duration > 240) {
            $this->error('Durasi slot harus antara 15 dan 240 menit.');

            return self::FAILURE;
        }

        $canteens = $this->resolveCanteens();

        if ($canteens->isEmpty()) {
            $this->error('Tidak ada kantin aktif yang cocok dengan filter.');

            return self::FAILURE;
        }

        $rows = [];

        foreach ($canteens as $canteen) {
            try {
                $result = $action->handle($canteen, $from, $to, $duration);
            } catch (InvalidArgumentException $exception) {
                $this->error("{$canteen->code}: {$exception->getMessage()}");

                return self::FAILURE;
            }

            $rows[] = [
                $canteen->code,
                $canteen->name,
                $result['created'],
                $result['existing'],
                $canteen->timeSlots()->count(),
            ];
        }

        $this->table(['Kode', 'Kantin', 'Slot baru', 'Sudah ada', 'Total slot'], $rows);
        $this->info("Selesai untuk rentang {$from->toDateString()} – {$to->toDateString()} dengan durasi {$duration} menit.");

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, Canteen>
     */
    private function resolveCanteens(): Collection
    {
        $filter = $this->option('canteen');
        $query = Canteen::query()->active()->orderBy('code');

        if (is_string($filter) && $filter !== '') {
            $query->where(function ($builder) use ($filter): void {
                $builder->where('code', $filter);

                if (ctype_digit($filter)) {
                    $builder->orWhere('id', (int) $filter);
                }
            });
        }

        return $query->get();
    }
}
