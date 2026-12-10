<?php

use App\Models\Canteen;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

/**
 * Payload update kantin yang lengkap tanpa mengubah data yang ada.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function staffAssignmentPayload(Canteen $canteen, array $overrides = []): array
{
    return [
        'code' => $canteen->code,
        'name' => $canteen->name,
        'location' => $canteen->location,
        'open_time' => $canteen->open_time?->format('H:i') ?? '10:00',
        'close_time' => $canteen->close_time?->format('H:i') ?? '15:00',
        'no_show_grace_minutes' => $canteen->no_show_grace_minutes,
        'auto_release_before_minutes' => $canteen->auto_release_before_minutes,
        'is_active' => $canteen->is_active,
        ...$overrides,
    ];
}

test('the canteen form exposes assignable canteen staff', function () {
    $canteen = Canteen::factory()->create();
    $staff = User::factory()->canteenStaff()->create(['name' => 'Penjaga Berkah']);
    User::factory()->user()->create(['name' => 'Mahasiswa Biasa']);
    $canteen->staff()->attach($staff);

    $this->actingAs($this->admin)
        ->get(route('admin.canteens.edit', $canteen))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Canteens/Form')
            ->has('staff', 1)
            ->where('staff.0.id', $staff->id)
            ->has('staffOptions', 1)
            ->where('staffOptions.0.id', $staff->id)
            ->where('staffOptions.0.name', 'Penjaga Berkah')
        );
});

test('the create form also exposes canteen staff options', function () {
    User::factory()->canteenStaff()->create(['name' => 'Penjaga Baru']);

    $this->actingAs($this->admin)
        ->get(route('admin.canteens.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('staff', 0)
            ->has('staffOptions', 1)
            ->where('staffOptions.0.name', 'Penjaga Baru')
        );
});

test('an admin assigns and unassigns canteen staff', function () {
    $canteen = Canteen::factory()->create();
    $first = User::factory()->canteenStaff()->create();
    $second = User::factory()->canteenStaff()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.update', $canteen), staffAssignmentPayload($canteen, [
            'staff_ids' => [$first->id, $second->id],
        ]))
        ->assertSessionHasNoErrors();

    expect($canteen->staff()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$first->id, $second->id])->sort()->values()->all());

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.update', $canteen), staffAssignmentPayload($canteen, [
            'staff_ids' => [$second->id],
        ]))
        ->assertSessionHasNoErrors();

    expect($canteen->staff()->pluck('users.id')->all())->toBe([$second->id]);

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.update', $canteen), staffAssignmentPayload($canteen, [
            'staff_ids' => [],
        ]))
        ->assertSessionHasNoErrors();

    expect($canteen->staff()->count())->toBe(0);
});

test('only users with the canteen staff role can be assigned', function () {
    $canteen = Canteen::factory()->create();
    $regular = User::factory()->user()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.update', $canteen), staffAssignmentPayload($canteen, [
            'staff_ids' => [$regular->id],
        ]))
        ->assertSessionHasErrors('staff_ids.0');

    expect($canteen->staff()->count())->toBe(0);
});

test('updating a canteen without staff ids keeps the current assignment', function () {
    $canteen = Canteen::factory()->create();
    $staff = User::factory()->canteenStaff()->create();
    $canteen->staff()->attach($staff);

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.update', $canteen), staffAssignmentPayload($canteen, [
            'name' => 'Kantin Berkah Baru',
        ]))
        ->assertSessionHasNoErrors();

    expect($canteen->refresh()->name)->toBe('Kantin Berkah Baru')
        ->and($canteen->staff()->pluck('users.id')->all())->toBe([$staff->id]);
});
