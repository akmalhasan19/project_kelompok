<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\RuleResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Tabel reservasi/klaim baru dibuat pada F05. Selama migrasinya belum ada,
 * test availability membuat tabel minimal dengan index yang sama.
 */
function ensureAvailabilityReservationTables(): void
{
    if (! Schema::hasTable('reservations')) {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('facility_id')->nullable();
            $table->unsignedBigInteger('canteen_table_id')->nullable();
            $table->unsignedBigInteger('time_slot_id')->nullable();
            $table->date('service_date')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 30);
            $table->unsignedSmallInteger('participant_count')->default(1);
            $table->timestamps();

            $table->index(['facility_id', 'status', 'starts_at', 'ends_at']);
        });
    }

    if (! Schema::hasTable('slot_claims')) {
        Schema::create('slot_claims', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id')->nullable();
            $table->unsignedBigInteger('canteen_table_id');
            $table->unsignedBigInteger('time_slot_id');
            $table->date('service_date');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['canteen_table_id', 'time_slot_id', 'service_date']);
        });
    }
}

/**
 * Fasilitas dengan jam operasional Senin-Jumat 07:00-21:00 dan aturan tetap.
 *
 * @param  array<string, mixed>  $overrides
 */
function makeAvailabilityFacility(array $overrides = []): Facility
{
    $type = FacilityType::factory()->classroom()->create();

    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'capacity' => 20,
        'buffer_minutes' => 15,
        'min_duration_minutes' => 30,
        'max_duration_minutes' => 240,
        'min_notice_hours' => 2,
        'max_advance_days' => 14,
        'weekly_quota' => 3,
        'requires_approval' => true,
        ...$overrides,
    ]);

    foreach (range(1, 5) as $day) {
        $facility->operatingHours()->create([
            'day_of_week' => $day,
            'opens_at' => '07:00',
            'closes_at' => '21:00',
        ]);
    }

    return $facility->refresh();
}

/**
 * Konteks interval untuk fasilitas dengan jam lokal `H:i`.
 */
function availabilityContextForFacility(
    Facility $facility,
    string $date,
    string $from,
    string $to,
    int $participants = 5,
): AvailabilityContext {
    $rules = app(RuleResolver::class)->forFacility($facility);
    $context = AvailabilityContext::make('interval', $facility, $date, $rules, $participants);

    return $context->withSchedule(
        $context->atLocalTime($from),
        $context->atLocalTime($to),
    );
}

/**
 * Konteks slot meja kantin.
 */
function availabilityContextForTable(
    CanteenTable $table,
    TimeSlot $slot,
    string $date,
    int $participants = 2,
): AvailabilityContext {
    $rules = app(RuleResolver::class)->forCanteenTable($table);

    return AvailabilityContext::make('table_slot', $table, $date, $rules, $participants)
        ->withTimeSlot($slot);
}

/**
 * Sisipkan satu baris reservasi mentah (UTC, tanpa model F05).
 *
 * @param  array<string, mixed>  $attributes
 */
function seedAvailabilityReservation(array $attributes = []): int
{
    ensureAvailabilityReservationTables();

    return DB::table('reservations')->insertGetId(array_merge([
        'code' => 'RSV-TEST-'.Str::upper(Str::random(8)),
        'user_id' => User::factory()->create()->id,
        'facility_id' => null,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => null,
        'starts_at' => '2026-12-02 03:00:00',
        'ends_at' => '2026-12-02 04:00:00',
        'status' => 'pending',
        'participant_count' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributes));
}

/**
 * Waktu lokal Asia/Jakarta menjadi string UTC siap simpan.
 */
function availabilityUtc(string $localDateTime): string
{
    return CarbonImmutable::parse($localDateTime, 'Asia/Jakarta')->utc()->toDateTimeString();
}

/**
 * Payload booking ruangan standar untuk suite regresi F11.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function regressionRoomPayload(array $overrides = []): array
{
    return array_merge([
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 5,
        'purpose' => 'Regresi aturan bisnis',
        'contact_phone' => '081234567890',
    ], $overrides);
}

/**
 * Kantin, meja empat kursi, dan slot aktif untuk suite regresi F11.
 *
 * @return array{canteen: Canteen, table: CanteenTable, slot: TimeSlot}
 */
function regressionCanteenSet(): array
{
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create([
        'canteen_id' => $canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
    ]);

    return ['canteen' => $canteen, 'table' => $table, 'slot' => $slot];
}

/**
 * Reservasi ruangan pending pada 2026-12-02 10:00–11:00 WIB.
 *
 * @param  array<string, mixed>  $overrides
 */
function regressionPendingRoom(Facility $facility, User $user, array $overrides = []): Reservation
{
    return Reservation::factory()->pending()->create(array_merge([
        'user_id' => $user->getKey(),
        'facility_id' => $facility->getKey(),
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 5,
    ], $overrides));
}
