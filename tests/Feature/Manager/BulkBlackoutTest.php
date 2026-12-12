<?php

use App\Models\AuditLog;
use App\Models\BlackoutDate;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    Mail::fake();

    $this->admin = User::factory()->admin()->create();
    $this->manager = User::factory()->manager()->create();

    $this->building = Building::factory()->create(['name' => 'Gedung A']);
    $this->otherBuilding = Building::factory()->create(['name' => 'Gedung B']);

    $this->firstFacility = Facility::factory()->create(['building_id' => $this->building->id]);
    $this->secondFacility = Facility::factory()->create(['building_id' => $this->building->id]);
    $this->unassignedFacility = Facility::factory()->create(['building_id' => $this->building->id]);
    $this->otherBuildingFacility = Facility::factory()->create(['building_id' => $this->otherBuilding->id]);

    $this->manager->managedFacilities()->attach([
        $this->firstFacility->id,
        $this->secondFacility->id,
    ]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function bulkBlackoutTestPayload(array $overrides = []): array
{
    return [
        'scope' => 'single',
        'facility_id' => null,
        'facility_ids' => [],
        'building_id' => null,
        'title' => 'Libur Nasional',
        'starts_at' => '2026-12-05 08:00',
        'ends_at' => '2026-12-05 12:00',
        'reason' => 'Kampus libur.',
        ...$overrides,
    ];
}

test('an admin creates one blackout per selected facility and reports the affected reservation', function () {
    $applicant = User::factory()->create();
    Reservation::factory()->approved()->create([
        'user_id' => $applicant->id,
        'facility_id' => $this->firstFacility->id,
        'service_date' => '2026-12-05',
        'starts_at' => Carbon\Carbon::parse('2026-12-05 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-05 10:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->admin)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'selected',
            'facility_ids' => [$this->firstFacility->id, $this->secondFacility->id],
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('warning');

    expect(BlackoutDate::query()->count())->toBe(2)
        ->and(BlackoutDate::query()->whereIn('facility_id', [
            $this->firstFacility->id,
            $this->secondFacility->id,
        ])->count())->toBe(2);

    expect(AuditLog::query()->where('action', 'blackout.created')->count())->toBe(2);

    $notification = Notification::query()
        ->where('user_id', $applicant->id)
        ->where('type', 'blackout_impact')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->body)->toContain('Libur Nasional')
        ->and(session('warning'))->toContain('2 fasilitas')
        ->and(session('warning'))->toContain('1 reservasi aktif');
});

test('a manager creates a building-wide blackout only for assigned facilities', function () {
    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'building',
            'building_id' => $this->building->id,
        ]))
        ->assertSessionHasNoErrors();

    expect(BlackoutDate::query()->count())->toBe(2)
        ->and(BlackoutDate::query()->where('facility_id', $this->unassignedFacility->id)->exists())->toBeFalse()
        ->and(BlackoutDate::query()->where('facility_id', $this->otherBuildingFacility->id)->exists())->toBeFalse();
});

test('a manager creates a bulk blackout for all managed facilities', function () {
    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'all_managed',
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(BlackoutDate::query()->count())->toBe(2)
        ->and(session('success'))->toContain('2 fasilitas');
});

test('a manager is forbidden from including a facility outside the assignment', function () {
    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'selected',
            'facility_ids' => [$this->firstFacility->id, $this->unassignedFacility->id],
        ]))
        ->assertForbidden();

    expect(BlackoutDate::query()->count())->toBe(0);
});

test('a legacy payload with a single facility_id still creates one blackout', function () {
    $payload = bulkBlackoutTestPayload(['facility_id' => $this->firstFacility->id]);
    unset($payload['scope']);

    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), $payload)
        ->assertSessionHasNoErrors();

    expect(BlackoutDate::query()->count())->toBe(1)
        ->and(BlackoutDate::query()->first()?->facility_id)->toBe($this->firstFacility->id);
});

test('an invalid time range creates no blackouts', function () {
    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'all_managed',
            'ends_at' => '2026-12-05 07:00',
        ]))
        ->assertSessionHasErrors('ends_at');

    expect(BlackoutDate::query()->count())->toBe(0);
});

test('the manager blackout index exposes buildings for the scope selector', function () {
    $this->actingAs($this->manager)
        ->get(route('manager.blackouts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Manager/Blackouts')
            ->has('buildings', 1)
            ->where('buildings.0.id', $this->building->id)
        );
});

test('an admin creates a building-wide bulk blackout', function () {
    $this->actingAs($this->admin)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'building',
            'building_id' => $this->building->id,
        ]))
        ->assertSessionHasNoErrors();

    expect(BlackoutDate::query()->count())->toBe(3);
});

test('an admin creates a bulk blackout for all managed facilities', function () {
    $this->actingAs($this->admin)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'all_managed',
        ]))
        ->assertSessionHasNoErrors();

    expect(BlackoutDate::query()->count())->toBe(4);
});

test('a manager creates a bulk blackout for explicitly selected assigned facilities', function () {
    $this->actingAs($this->manager)
        ->post(route('manager.blackouts.store'), bulkBlackoutTestPayload([
            'scope' => 'selected',
            'facility_ids' => [$this->firstFacility->id, $this->secondFacility->id],
        ]))
        ->assertSessionHasNoErrors();

    expect(BlackoutDate::query()->count())->toBe(2)
        ->and(BlackoutDate::query()->where('facility_id', $this->unassignedFacility->id)->exists())->toBeFalse();
});
