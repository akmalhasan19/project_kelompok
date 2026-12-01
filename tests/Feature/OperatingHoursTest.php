<?php

use App\Models\Facility;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->facility = Facility::factory()->create();
});

test('an admin can store operating hours for a day', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.facilities.hours.update', [
            'facility' => $this->facility,
            'day' => 1,
        ]), [
            'is_closed' => false,
            'opens_at' => '07:00',
            'closes_at' => '21:00',
        ])
        ->assertSessionHasNoErrors();

    $hour = $this->facility->operatingHours()->where('day_of_week', 1)->sole();

    expect($hour->opens_at->format('H:i'))->toBe('07:00')
        ->and($hour->closes_at->format('H:i'))->toBe('21:00')
        ->and($hour->is_closed)->toBeFalse();
});

test('saving the same day twice updates the existing row', function () {
    foreach (['08:00', '09:00'] as $opensAt) {
        $this->actingAs($this->admin)->patch(
            route('admin.facilities.hours.update', [
                'facility' => $this->facility,
                'day' => 3,
            ]),
            [
                'is_closed' => false,
                'opens_at' => $opensAt,
                'closes_at' => '17:00',
            ],
        )->assertSessionHasNoErrors();
    }

    expect($this->facility->operatingHours()->where('day_of_week', 3)->count())->toBe(1)
        ->and($this->facility->operatingHours()->where('day_of_week', 3)->sole()->opens_at->format('H:i'))->toBe('09:00');
});

test('a facility can only have one row per day at the database level', function () {
    $this->facility->operatingHours()->create([
        'day_of_week' => 2,
        'opens_at' => '08:00',
        'closes_at' => '16:00',
    ]);

    expect(fn () => $this->facility->operatingHours()->create([
        'day_of_week' => 2,
        'opens_at' => '09:00',
        'closes_at' => '17:00',
    ]))->toThrow(QueryException::class);
});

test('a closed day does not require opening times', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.facilities.hours.update', [
            'facility' => $this->facility,
            'day' => 0,
        ]), ['is_closed' => true])
        ->assertSessionHasNoErrors();

    $hour = $this->facility->operatingHours()->where('day_of_week', 0)->sole();

    expect($hour->is_closed)->toBeTrue();
});

test('an open day requires both opening and closing times', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.facilities.hours.update', [
            'facility' => $this->facility,
            'day' => 4,
        ]), ['is_closed' => false])
        ->assertSessionHasErrors(['opens_at', 'closes_at']);

    expect($this->facility->operatingHours()->count())->toBe(0);
});

test('overnight operating hours are stored and flagged', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.facilities.hours.update', [
            'facility' => $this->facility,
            'day' => 5,
        ]), [
            'is_closed' => false,
            'opens_at' => '22:00',
            'closes_at' => '02:00',
        ])
        ->assertSessionHasNoErrors();

    $hour = $this->facility->operatingHours()->where('day_of_week', 5)->sole();

    expect($hour->closes_at)->toBeInstanceOf(Carbon::class)
        ->and($hour->isOvernight())->toBeTrue();
});

test('invalid day numbers are not routable', function () {
    $this->actingAs($this->admin)
        ->patch('/admin/facilities/'.$this->facility->id.'/hours/7', [
            'is_closed' => true,
        ])
        ->assertNotFound();
});

test('regular users and guests cannot change operating hours', function () {
    $user = User::factory()->user()->create();

    $this->actingAs($user)
        ->patch(route('admin.facilities.hours.update', [
            'facility' => $this->facility,
            'day' => 1,
        ]), ['is_closed' => true])
        ->assertForbidden();

    auth()->logout();

    $this->patch(route('admin.facilities.hours.update', [
        'facility' => $this->facility,
        'day' => 1,
    ]), ['is_closed' => true])->assertRedirect('/login');
});
