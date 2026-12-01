<?php

use App\Actions\Canteen\GenerateTimeSlotsAction;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

function generateSlots(Canteen $canteen, int $duration = 30): array
{
    return app(GenerateTimeSlotsAction::class)->handle(
        $canteen,
        Carbon::parse('2026-12-10'),
        Carbon::parse('2026-12-17'),
        $duration,
    );
}

test('the generator creates adjacent 30 minute slots from opening hours', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '11:00',
        'close_time' => '13:30',
    ]);

    $result = generateSlots($canteen);

    $slots = $canteen->timeSlots()->orderBy('sort_order')->get();

    expect($result['created'])->toBe(5)
        ->and($result['existing'])->toBe(0)
        ->and($slots)->toHaveCount(5)
        ->and($slots->pluck('label')->all())->toBe([
            '11:00–11:30',
            '11:30–12:00',
            '12:00–12:30',
            '12:30–13:00',
            '13:00–13:30',
        ])
        ->and($slots->first()->start_time->format('H:i'))->toBe('11:00')
        ->and($slots->last()->end_time->format('H:i'))->toBe('13:30');
});

test('running the generator twice does not duplicate slots', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '11:00',
        'close_time' => '13:30',
    ]);

    generateSlots($canteen);
    $result = generateSlots($canteen);

    expect($result['created'])->toBe(0)
        ->and($result['existing'])->toBe(5)
        ->and(TimeSlot::query()->count())->toBe(5);
});

test('a custom duration produces non overlapping slots capped at closing time', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '10:00',
        'close_time' => '12:00',
    ]);

    generateSlots($canteen, 45);

    $slots = $canteen->timeSlots()->orderBy('sort_order')->get();

    expect($slots)->toHaveCount(3)
        ->and($slots->pluck('label')->all())->toBe([
            '10:00–10:45',
            '10:45–11:30',
            '11:30–12:00',
        ]);
});

test('the command generates slots for every active canteen and is idempotent', function () {
    $first = Canteen::factory()->create(['code' => 'KNT-A', 'open_time' => '10:00', 'close_time' => '11:00']);
    $second = Canteen::factory()->create(['code' => 'KNT-B', 'open_time' => '12:00', 'close_time' => '13:00']);
    $inactive = Canteen::factory()->inactive()->create(['code' => 'KNT-C']);

    $this->artisan('canteen:generate-slots')
        ->expectsOutputToContain('KNT-A')
        ->assertSuccessful();

    expect($first->timeSlots()->count())->toBe(2)
        ->and($second->timeSlots()->count())->toBe(2)
        ->and($inactive->timeSlots()->count())->toBe(0);

    $this->artisan('canteen:generate-slots')->assertSuccessful();

    expect(TimeSlot::query()->count())->toBe(4);
});

test('the command can target one canteen by code', function () {
    Canteen::factory()->create(['code' => 'KNT-A', 'open_time' => '10:00', 'close_time' => '11:00']);
    $target = Canteen::factory()->create(['code' => 'KNT-B', 'open_time' => '12:00', 'close_time' => '12:30']);

    $this->artisan('canteen:generate-slots', ['--canteen' => 'KNT-B'])->assertSuccessful();

    expect($target->timeSlots()->count())->toBe(1)
        ->and(TimeSlot::query()->count())->toBe(1);
});

test('the command fails for an unknown canteen or invalid duration', function () {
    $this->artisan('canteen:generate-slots', ['--canteen' => 'KNT-UNKNOWN'])->assertFailed();

    Canteen::factory()->create();

    $this->artisan('canteen:generate-slots', ['--duration' => 5])->assertFailed();
});

test('the generate endpoint validates the date range and duration', function () {
    $canteen = Canteen::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.slots.generate', $canteen), [
            'from' => '2026-12-17',
            'to' => '2026-12-10',
            'duration' => 22,
        ])
        ->assertSessionHasErrors(['to', 'duration']);

    expect($canteen->timeSlots()->count())->toBe(0);
});

test('the generate endpoint creates slots for an admin', function () {
    $canteen = Canteen::factory()->create([
        'open_time' => '11:00',
        'close_time' => '12:00',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.slots.generate', $canteen), [
            'from' => '2026-12-10',
            'to' => '2026-12-17',
            'duration' => 30,
        ])
        ->assertSessionHasNoErrors();

    expect($canteen->timeSlots()->count())->toBe(2);
});

test('a slot used by an active reservation cannot be changed or deleted', function () {
    $canteen = Canteen::factory()->create();
    $slot = $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);

    $table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);
    $serviceDate = Carbon::parse('2026-12-10', 'Asia/Jakarta');

    $reservationId = DB::table('reservations')->insertGetId([
        'code' => 'RSV-SLOT-TEST',
        'user_id' => $this->admin->id,
        'facility_id' => null,
        'canteen_table_id' => $table->id,
        'time_slot_id' => $slot->id,
        'service_date' => $serviceDate->toDateString(),
        'starts_at' => $serviceDate->copy()->setTime(11, 0)->utc()->toDateTimeString(),
        'ends_at' => $serviceDate->copy()->setTime(11, 30)->utc()->toDateTimeString(),
        'status' => 'pending',
        'participant_count' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.slots.update', [
            'canteen' => $canteen,
            'slot' => $slot,
        ]), ['is_active' => false])
        ->assertSessionHas('error');

    $this->actingAs($this->admin)
        ->delete(route('admin.canteens.slots.destroy', [
            'canteen' => $canteen,
            'slot' => $slot,
        ]))
        ->assertSessionHas('error');

    expect($slot->refresh()->is_active)->toBeTrue()
        ->and(TimeSlot::query()->whereKey($slot->id)->exists())->toBeTrue();

    DB::table('reservations')->where('id', $reservationId)->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.canteens.slots.destroy', [
            'canteen' => $canteen,
            'slot' => $slot,
        ]))
        ->assertSessionHasNoErrors();

    expect(TimeSlot::query()->whereKey($slot->id)->exists())->toBeFalse();
});
