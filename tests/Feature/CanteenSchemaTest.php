<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Database\Seeders\CanteenSeeder;
use Illuminate\Database\QueryException;

test('canteen codes are unique', function () {
    Canteen::factory()->create(['code' => 'KNT-01']);

    expect(fn () => Canteen::factory()->create(['code' => 'KNT-01']))
        ->toThrow(QueryException::class);

    expect(Canteen::query()->where('code', 'KNT-01')->count())->toBe(1);
});

test('table codes are unique within a canteen', function () {
    $canteen = Canteen::factory()->create();

    $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);

    expect(fn () => $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 2]))
        ->toThrow(QueryException::class);
});

test('the same table code may exist in different canteens', function () {
    $first = Canteen::factory()->create();
    $second = Canteen::factory()->create();

    $first->tables()->create(['code' => 'M-01', 'seat_count' => 4]);
    $second->tables()->create(['code' => 'M-01', 'seat_count' => 4]);

    expect(CanteenTable::query()->where('code', 'M-01')->count())->toBe(2);
});

test('time slots are unique per canteen interval', function () {
    $canteen = Canteen::factory()->create();

    $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
        'sort_order' => 0,
    ]);

    expect(fn () => $canteen->timeSlots()->create([
        'label' => 'Duplikat',
        'start_time' => '11:00',
        'end_time' => '11:30',
        'sort_order' => 1,
    ]))->toThrow(QueryException::class);

    $other = Canteen::factory()->create();

    $other->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
        'sort_order' => 0,
    ]);

    expect(TimeSlot::query()->count())->toBe(2);
});

test('canteen exposes its tables and time slots relations', function () {
    $canteen = Canteen::factory()->create();

    $table = $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);
    $slot = $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);

    expect($canteen->tables)->toHaveCount(1)
        ->and($canteen->timeSlots)->toHaveCount(1)
        ->and($table->canteen->is($canteen))->toBeTrue()
        ->and($slot->canteen->is($canteen))->toBeTrue();
});

test('active scopes exclude inactive canteens, tables, and slots', function () {
    $active = Canteen::factory()->create();
    $archived = Canteen::factory()->inactive()->create();

    $activeTable = $active->tables()->create(['code' => 'A-01', 'seat_count' => 2]);
    $archivedTable = $active->tables()->create([
        'code' => 'A-02',
        'seat_count' => 2,
        'is_active' => false,
    ]);

    $activeSlot = $active->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);
    $archivedSlot = $active->timeSlots()->create([
        'label' => '11:30–12:00',
        'start_time' => '11:30',
        'end_time' => '12:00',
        'is_active' => false,
    ]);

    expect(Canteen::query()->active()->pluck('id')->all())->toContain($active->id)
        ->and(Canteen::query()->active()->pluck('id')->all())->not->toContain($archived->id)
        ->and(CanteenTable::query()->active()->pluck('id')->all())->toContain($activeTable->id)
        ->and(CanteenTable::query()->active()->pluck('id')->all())->not->toContain($archivedTable->id)
        ->and(TimeSlot::query()->active()->pluck('id')->all())->toContain($activeSlot->id)
        ->and(TimeSlot::query()->active()->pluck('id')->all())->not->toContain($archivedSlot->id);
});

test('canteen and slot times are cast to Carbon', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00',
        'close_time' => '15:00',
    ]);

    $slot = $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);

    expect($canteen->open_time)->toBeInstanceOf(Carbon::class)
        ->and($canteen->open_time->format('H:i'))->toBe('10:00')
        ->and($canteen->operatingHoursLabel())->toBe('10:00 – 15:00')
        ->and($slot->start_time)->toBeInstanceOf(Carbon::class)
        ->and($slot->start_time->format('H:i'))->toBe('11:00')
        ->and($slot->end_time->format('H:i'))->toBe('11:30');
});

test('the canteen seeder creates demo canteens with varied tables and slots', function () {
    $this->seed(CanteenSeeder::class);

    $berkah = Canteen::query()->where('code', 'KNT-BERKAH')->sole();
    $puputan = Canteen::query()->where('code', 'KNT-PUPUTAN')->sole();

    $berkahSlots = $berkah->timeSlots()->orderBy('sort_order')->get();
    $seats = $berkah->tables()->pluck('seat_count')->unique()->sort()->values()->all();

    expect(Canteen::query()->count())->toBe(2)
        ->and($berkah->name)->toBe('Kantin Berkah')
        ->and($berkah->tables()->count())->toBe(8)
        ->and($berkah->no_show_grace_minutes)->toBe(15)
        ->and($seats)->toBe([2, 4, 6])
        ->and($berkahSlots)->toHaveCount(5)
        ->and($berkahSlots->first()->start_time->format('H:i'))->toBe('11:00')
        ->and($berkahSlots->first()->end_time->format('H:i'))->toBe('11:30')
        ->and($berkahSlots->last()->start_time->format('H:i'))->toBe('13:00')
        ->and($berkahSlots->last()->end_time->format('H:i'))->toBe('13:30')
        ->and($puputan->tables()->count())->toBe(4)
        ->and($puputan->timeSlots()->count())->toBe(8);
});

test('the canteen seeder is idempotent', function () {
    $this->seed(CanteenSeeder::class);
    $this->seed(CanteenSeeder::class);

    $berkah = Canteen::query()->where('code', 'KNT-BERKAH')->sole();

    expect(Canteen::query()->count())->toBe(2)
        ->and(CanteenTable::query()->count())->toBe(12)
        ->and(TimeSlot::query()->count())->toBe(13)
        ->and($berkah->tables()->count())->toBe(8);
});
