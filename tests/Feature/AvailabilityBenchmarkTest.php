<?php

use App\Models\User;
use App\Services\Availability\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('availability keeps p95 under 500 ms with 1000 reservations', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $facility = makeAvailabilityFacility();
    $user = User::factory()->create();
    ensureAvailabilityReservationTables();

    $rows = [];

    for ($i = 0; $i < 1000; $i++) {
        $day = 2 + ($i % 5);
        $hour = 7 + ($i % 12);
        $startsAt = availabilityUtc(sprintf('2026-12-%02d %02d:00', $day, $hour));

        $rows[] = [
            'code' => 'RSV-BENCH-'.$i,
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'canteen_table_id' => null,
            'time_slot_id' => null,
            'service_date' => sprintf('2026-12-%02d', $day),
            'starts_at' => $startsAt,
            'ends_at' => availabilityUtc(sprintf('2026-12-%02d %02d:30', $day, $hour)),
            'status' => $i % 4 === 0 ? 'approved' : 'cancelled',
            'participant_count' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    foreach (array_chunk($rows, 250) as $chunk) {
        DB::table('reservations')->insert($chunk);
    }

    $indexes = collect(DB::select("PRAGMA index_list('reservations')"))->pluck('name');
    expect($indexes->contains(fn (string $name): bool => str_contains($name, 'facility_id')))->toBeTrue();

    $durations = [];

    for ($i = 0; $i < 20; $i++) {
        $started = hrtime(true);
        app(AvailabilityService::class)->forFacility($facility->refresh(), '2026-12-02', 5);
        $durations[] = (hrtime(true) - $started) / 1_000_000;
    }

    sort($durations);
    $p95 = $durations[(int) floor(0.95 * (count($durations) - 1))];

    fwrite(STDERR, sprintf("\nAvailability p95: %.2f ms\n", $p95));

    expect(Schema::hasTable('reservations'))->toBeTrue()
        ->and($p95)->toBeLessThan(500.0);
});
