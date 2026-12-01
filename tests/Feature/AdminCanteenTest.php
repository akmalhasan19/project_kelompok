<?php

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

function canteenPayload(array $overrides = []): array
{
    return [
        'code' => 'KNT-01',
        'name' => 'Kantin Berkah',
        'location' => 'Gedung C, Lantai 1',
        'open_time' => '10:00',
        'close_time' => '15:00',
        'no_show_grace_minutes' => 15,
        'auto_release_before_minutes' => 10,
        'is_active' => true,
        ...$overrides,
    ];
}

function canteenTablePayload(array $overrides = []): array
{
    return [
        'code' => 'M-01',
        'seat_count' => 4,
        'zone' => 'Tengah',
        'is_active' => true,
        ...$overrides,
    ];
}

test('an admin creates a canteen', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.canteens.store'), canteenPayload())
        ->assertSessionHasNoErrors();

    $canteen = Canteen::query()->sole();

    expect($canteen->code)->toBe('KNT-01')
        ->and($canteen->name)->toBe('Kantin Berkah')
        ->and($canteen->no_show_grace_minutes)->toBe(15)
        ->and($canteen->is_active)->toBeTrue();

    $this->assertModelExists($canteen);
    $this->actingAs($this->admin)->get(route('admin.canteens.edit', $canteen))->assertOk();
});

test('canteen codes are unique and closing time must follow opening time', function () {
    Canteen::factory()->create(['code' => 'KNT-01']);

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.store'), canteenPayload(['code' => 'knt-01']))
        ->assertSessionHasErrors('code');

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.store'), canteenPayload([
            'code' => 'KNT-02',
            'open_time' => '15:00',
            'close_time' => '10:00',
        ]))
        ->assertSessionHasErrors('close_time');

    expect(Canteen::query()->count())->toBe(1);
});

test('grace and auto release minutes must not be negative', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.canteens.store'), canteenPayload([
            'no_show_grace_minutes' => -1,
            'auto_release_before_minutes' => -5,
        ]))
        ->assertSessionHasErrors(['no_show_grace_minutes', 'auto_release_before_minutes']);

    expect(Canteen::query()->count())->toBe(0);
});

test('an admin adds and updates a table', function () {
    $canteen = Canteen::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.tables.store', $canteen), canteenTablePayload())
        ->assertSessionHasNoErrors();

    $table = $canteen->tables()->sole();

    expect($table->code)->toBe('M-01')
        ->and($table->seat_count)->toBe(4)
        ->and($table->is_active)->toBeTrue();

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.tables.update', [
            'canteen' => $canteen,
            'table' => $table,
        ]), canteenTablePayload(['seat_count' => 6, 'zone' => 'Outdoor']))
        ->assertSessionHasNoErrors();

    expect($table->refresh()->seat_count)->toBe(6)
        ->and($table->zone)->toBe('Outdoor');
});

test('table codes are unique per canteen and seat count must be positive', function () {
    $canteen = Canteen::factory()->create();
    $other = Canteen::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.tables.store', $canteen), canteenTablePayload(['seat_count' => 0]))
        ->assertSessionHasErrors('seat_count');

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.tables.store', $canteen), canteenTablePayload())
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.tables.store', $canteen), canteenTablePayload())
        ->assertSessionHasErrors('code');

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.tables.store', $other), canteenTablePayload())
        ->assertSessionHasNoErrors();

    expect(CanteenTable::query()->where('code', 'M-01')->count())->toBe(2);
});

test('an active table cannot be deleted but can be archived first', function () {
    $canteen = Canteen::factory()->create();
    $table = $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);

    $this->actingAs($this->admin)
        ->delete(route('admin.canteens.tables.destroy', [
            'canteen' => $canteen,
            'table' => $table,
        ]))
        ->assertSessionHas('error');

    expect($table->fresh())->not->toBeNull();

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.tables.archive', [
            'canteen' => $canteen,
            'table' => $table,
        ]))
        ->assertSessionHasNoErrors();

    expect($table->refresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->delete(route('admin.canteens.tables.destroy', [
            'canteen' => $canteen,
            'table' => $table,
        ]))
        ->assertSessionHasNoErrors();

    $this->assertSoftDeleted($table);
});

test('a table from another canteen cannot be changed through a mismatched route', function () {
    $canteen = Canteen::factory()->create();
    $other = Canteen::factory()->create();
    $table = $other->tables()->create(['code' => 'M-01', 'seat_count' => 4]);

    $this->actingAs($this->admin)
        ->patch(route('admin.canteens.tables.update', [
            'canteen' => $canteen,
            'table' => $table,
        ]), canteenTablePayload(['seat_count' => 6]))
        ->assertNotFound();

    expect($table->refresh()->seat_count)->toBe(4);
});

test('an admin archives a canteen without deleting its tables and slots', function () {
    $canteen = Canteen::factory()->create();
    $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);
    $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.canteens.archive', $canteen))
        ->assertSessionHasNoErrors();

    expect($canteen->refresh()->is_active)->toBeFalse()
        ->and($canteen->tables()->count())->toBe(1)
        ->and($canteen->timeSlots()->count())->toBe(1);

    $this->assertModelExists($canteen);
});

test('the create page exposes defaults and the edit page lists tables and slots', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.canteens.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Canteens/Form')
            ->where('canteen', null)
            ->where('defaults.no_show_grace_minutes', 15)
            ->has('tables', 0)
        );

    $canteen = Canteen::factory()->create();
    $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);
    $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.canteens.edit', $canteen))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Canteens/Form')
            ->where('canteen.id', $canteen->id)
            ->has('tables', 1)
            ->has('slots', 1)
        );
});

test('the admin index lists canteens with table and slot counts', function () {
    $canteen = Canteen::factory()->create(['name' => 'Kantin Berkah']);
    $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 2]);
    $canteen->tables()->create(['code' => 'M-02', 'seat_count' => 4]);
    $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.canteens.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Canteens/Index')
            ->has('canteens', 1)
            ->where('canteens.0.name', 'Kantin Berkah')
            ->where('canteens.0.tables_count', 2)
            ->where('canteens.0.slots_count', 1)
        );
});

test('non admin users cannot manage canteens', function () {
    $canteen = Canteen::factory()->create();
    $table = $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);

    foreach ([User::factory()->user()->create(), User::factory()->manager()->create()] as $actor) {
        $this->actingAs($actor)->get(route('admin.canteens.index'))->assertForbidden();
        $this->actingAs($actor)->post(route('admin.canteens.store'), canteenPayload())->assertForbidden();
        $this->actingAs($actor)->post(route('admin.canteens.tables.store', $canteen), canteenTablePayload())->assertForbidden();
        $this->actingAs($actor)->delete(route('admin.canteens.tables.destroy', [
            'canteen' => $canteen,
            'table' => $table,
        ]))->assertForbidden();
    }

    expect(Canteen::query()->count())->toBe(1)
        ->and($table->fresh())->not->toBeNull();
});

test('guests are redirected to login from admin canteen routes', function () {
    $this->get(route('admin.canteens.index'))->assertRedirect('/login');
    $this->get(route('admin.canteens.create'))->assertRedirect('/login');
});
