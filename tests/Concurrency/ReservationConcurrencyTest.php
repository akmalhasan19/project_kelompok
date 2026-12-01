<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Database SQLite file terpisah dengan transaksi IMMEDIATE dan busy timeout
 * agar penulisan paralel terserialisasi di Windows.
 */
function makeConcurrencyDatabase(): string
{
    $dbPath = storage_path('framework/testing/booking-'.Str::random(10).'.sqlite');

    if (! is_dir(dirname($dbPath))) {
        mkdir(dirname($dbPath), 0777, true);
    }

    touch($dbPath);

    config(['database.connections.concurrency' => [
        'driver' => 'sqlite',
        'database' => $dbPath,
        'prefix' => '',
        'foreign_key_constraints' => true,
        'busy_timeout' => 15000,
        'journal_mode' => 'WAL',
        'synchronous' => 'NORMAL',
        'transaction_mode' => 'IMMEDIATE',
    ]]);

    DB::purge('concurrency');
    Artisan::call('migrate', ['--database' => 'concurrency', '--force' => true]);

    DB::setDefaultConnection('concurrency');
    config(['database.default' => 'concurrency']);

    return $dbPath;
}

function cleanupConcurrencyDatabase(string $dbPath): void
{
    DB::setDefaultConnection('sqlite');
    config(['database.default' => 'sqlite']);

    // Koneksi harus dilepas lebih dulu agar file SQLite tidak terkunci di
    // Windows dan dapat dihapus.
    DB::purge('concurrency');

    @unlink($dbPath);
    @unlink($dbPath.'-wal');
    @unlink($dbPath.'-shm');
}

/**
 * Jalankan satu proses PHP per payload dan kembalikan hasil JSON-nya.
 *
 * @param  array<int, array<string, mixed>>  $payloads
 * @return array<int, array<string, mixed>>
 */
function runConcurrentAttempts(string $dbPath, array $payloads): array
{
    $processes = [];

    // Saat suite dijalankan di bawah phpdbg (pengukuran coverage F11), PHP_BINARY
    // menunjuk ke phpdbg.exe yang tidak bisa dipakai sebagai interpreter child.
    // Pakai php.exe dari direktori yang sama agar 50 proses tetap benar-benar paralel.
    $phpBinary = PHP_SAPI === 'phpdbg'
        ? str_replace('phpdbg', 'php', PHP_BINARY)
        : PHP_BINARY;

    foreach ($payloads as $payload) {
        $process = new Process(
            [$phpBinary, base_path('tests/Concurrency/attempt_booking.php'), json_encode($payload, JSON_THROW_ON_ERROR)],
            base_path(),
            [
                'APP_ENV' => 'testing',
                'APP_KEY' => (string) config('app.key'),
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => $dbPath,
                'CACHE_STORE' => 'database',
                'QUEUE_CONNECTION' => 'sync',
                'SESSION_DRIVER' => 'array',
                'MAIL_MAILER' => 'array',
                'BCRYPT_ROUNDS' => '4',
            ],
        );

        $process->setTimeout(60);
        $process->start();
        $processes[] = $process;
    }

    $results = [];

    foreach ($processes as $process) {
        $process->wait();

        $output = trim($process->getOutput());
        $decoded = json_decode($output, true);

        $results[] = is_array($decoded)
            ? $decoded
            : ['result' => 'error', 'message' => $output !== '' ? $output : $process->getErrorOutput()];
    }

    return $results;
}

test('exactly one of fifty parallel room bookings succeeds', function () {
    $dbPath = makeConcurrencyDatabase();

    try {
        /** @var Facility $facility */
        $facility = makeAvailabilityFacility();
        $user = User::factory()->create();

        $date = CarbonImmutable::now('Asia/Jakarta')->addDays(3)->startOfDay();

        while ($date->isWeekend()) {
            $date = $date->addDay();
        }

        $payload = [
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'data' => [
                'service_date' => $date->toDateString(),
                'starts_at' => '10:00',
                'ends_at' => '11:00',
                'participant_count' => 5,
            ],
        ];

        $results = runConcurrentAttempts($dbPath, array_fill(0, 50, $payload));

        $created = collect($results)->where('result', 'created');
        $conflicts = collect($results)->where('result', 'conflict');
        $errors = collect($results)->where('result', 'error');

        expect($created)->toHaveCount(1)
            ->and($conflicts)->toHaveCount(49)
            ->and($errors)->toHaveCount(0);

        $active = DB::table('reservations')
            ->where('facility_id', $facility->id)
            ->whereIn('status', ['pending', 'approved', 'checked_in'])
            ->get();

        expect($active)->toHaveCount(1)
            ->and($active->first()->code)->toBe($created->first()['code']);
    } finally {
        cleanupConcurrencyDatabase($dbPath);
    }
});

test('exactly one of twenty parallel table slot bookings succeeds', function () {
    $dbPath = makeConcurrencyDatabase();

    try {
        $canteen = Canteen::factory()->create([
            'open_time' => '10:00:00',
            'close_time' => '15:00:00',
        ]);
        /** @var CanteenTable $table */
        $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
        /** @var TimeSlot $slot */
        $slot = TimeSlot::factory()->create([
            'canteen_id' => $canteen->id,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
        ]);
        $user = User::factory()->create();

        $date = CarbonImmutable::now('Asia/Jakarta')->addDays(2)->toDateString();

        $payload = [
            'resource_type' => 'table_slot',
            'user_id' => $user->id,
            'table_id' => $table->id,
            'slot_id' => $slot->id,
            'data' => [
                'service_date' => $date,
                'participant_count' => 4,
            ],
        ];

        $results = runConcurrentAttempts($dbPath, array_fill(0, 20, $payload));

        $created = collect($results)->where('result', 'created');
        $errors = collect($results)->where('result', 'error');

        expect($created)->toHaveCount(1)
            ->and($errors)->toHaveCount(0)
            ->and(DB::table('reservations')->count())->toBe(1)
            ->and(DB::table('slot_claims')->count())->toBe(1);

        $claim = DB::table('slot_claims')->first();

        expect($claim->canteen_table_id)->toBe($table->id)
            ->and($claim->time_slot_id)->toBe($slot->id)
            ->and($claim->released_at)->toBeNull();
    } finally {
        cleanupConcurrencyDatabase($dbPath);
    }
});
