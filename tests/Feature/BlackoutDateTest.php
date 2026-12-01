<?php

use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->admin()->create();
    $this->facility = Facility::factory()->create();
});

test('an admin can create a blackout and it is stored in UTC', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facilities.blackouts.store', $this->facility), [
            'title' => 'Perawatan panggung',
            'starts_at' => '2026-12-06T10:00',
            'ends_at' => '2026-12-06T12:00',
            'reason' => 'Pengecekan tata suara',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('blackout_dates', [
        'facility_id' => $this->facility->id,
        'title' => 'Perawatan panggung',
        'starts_at' => '2026-12-06 03:00:00',
        'ends_at' => '2026-12-06 05:00:00',
        'reason' => 'Pengecekan tata suara',
        'created_by' => $this->admin->id,
    ]);
});

test('blackout end time must be after the start time', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facilities.blackouts.store', $this->facility), [
            'title' => 'Salah',
            'starts_at' => '2026-12-06T12:00',
            'ends_at' => '2026-12-06T10:00',
        ])
        ->assertSessionHasErrors('ends_at');

    expect(BlackoutDate::query()->count())->toBe(0);
});

test('a blackout requires a title and both times', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facilities.blackouts.store', $this->facility), [
            'title' => '',
        ])
        ->assertSessionHasErrors(['title', 'starts_at', 'ends_at']);
});

test('a manager cannot create a blackout on an unassigned facility', function () {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)
        ->post(route('admin.facilities.blackouts.store', $this->facility), [
            'title' => 'Perawatan',
            'starts_at' => '2026-12-06T10:00',
            'ends_at' => '2026-12-06T12:00',
        ])
        ->assertForbidden();

    expect(BlackoutDate::query()->count())->toBe(0);
});

test('an admin can delete a blackout of the same facility only', function () {
    $blackout = BlackoutDate::factory()->create([
        'facility_id' => $this->facility->id,
        'created_by' => $this->admin->id,
    ]);

    $other = Facility::factory()->create();
    $otherBlackout = BlackoutDate::factory()->create(['facility_id' => $other->id]);

    $this->actingAs($this->admin)
        ->delete(route('admin.facilities.blackouts.destroy', [
            'facility' => $other,
            'blackout' => $blackout,
        ]))
        ->assertNotFound();

    $this->actingAs($this->admin)
        ->delete(route('admin.facilities.blackouts.destroy', [
            'facility' => $this->facility,
            'blackout' => $blackout,
        ]))
        ->assertSessionHasNoErrors();

    expect($blackout->fresh())->toBeNull()
        ->and($otherBlackout->fresh())->not->toBeNull();
});

test('blackout exposes its facility and creator relations', function () {
    $blackout = BlackoutDate::factory()->create([
        'facility_id' => $this->facility->id,
        'created_by' => $this->admin->id,
    ]);

    expect($blackout->facility->is($this->facility))->toBeTrue()
        ->and($blackout->creator->is($this->admin))->toBeTrue();
});
