<?php

use App\Models\Canteen;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests only see active canteens in the catalog', function () {
    $active = Canteen::factory()->create(['name' => 'Kantin Berkah']);
    Canteen::factory()->inactive()->create(['name' => 'Kantin Arsip']);

    $active->tables()->create(['code' => 'M-01', 'seat_count' => 4]);
    $active->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
    ]);

    $this->get('/canteens')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Canteens/Index')
            ->has('canteens', 1)
            ->where('canteens.0.id', $active->id)
            ->where('canteens.0.name', 'Kantin Berkah')
            ->where('canteens.0.tables_count', 1)
            ->where('canteens.0.slots_count', 1)
            ->where('canteens.0.min_seats', 4)
            ->where('canteens.0.max_seats', 4)
        );
});

test('the canteen catalog eager loads tables without querying per card', function () {
    Canteen::factory()->count(5)->create()->each(function (Canteen $canteen): void {
        $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);
    });

    DB::enableQueryLog();
    $this->get('/canteens')->assertOk();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $canteenQueries = collect($queries)
        ->filter(fn (array $query) => str_contains($query['query'], 'from "canteens"'))
        ->count();

    expect($canteenQueries)->toBeLessThanOrEqual(3);
});

test('the detail page shows tables, slots, and canteen rules', function () {
    $canteen = Canteen::factory()->create([
        'name' => 'Kantin Berkah',
        'location' => 'Gedung C',
        'open_time' => '10:00',
        'close_time' => '15:00',
        'no_show_grace_minutes' => 15,
        'auto_release_before_minutes' => 10,
    ]);

    $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 2, 'zone' => 'Jendela']);
    $canteen->tables()->create(['code' => 'M-02', 'seat_count' => 6, 'zone' => 'Tengah']);
    $canteen->tables()->create(['code' => 'M-03', 'seat_count' => 4, 'is_active' => false]);
    $canteen->timeSlots()->create([
        'label' => '11:00–11:30',
        'start_time' => '11:00',
        'end_time' => '11:30',
        'sort_order' => 0,
    ]);
    $canteen->timeSlots()->create([
        'label' => '11:30–12:00',
        'start_time' => '11:30',
        'end_time' => '12:00',
        'sort_order' => 1,
        'is_active' => false,
    ]);

    $this->get('/canteens/'.$canteen->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Canteens/Show')
            ->where('canteen.id', $canteen->id)
            ->where('canteen.name', 'Kantin Berkah')
            ->where('canteen.open_time', '10:00')
            ->where('canteen.close_time', '15:00')
            ->where('canteen.no_show_grace_minutes', 15)
            ->where('canteen.auto_release_before_minutes', 10)
            ->has('canteen.tables', 2)
            ->where('canteen.tables.0.code', 'M-01')
            ->has('canteen.slots', 1)
            ->where('canteen.slots.0.label', '11:00–11:30')
            ->where('canteen.total_seats', 8)
            ->where('canteen.max_seats', 6)
        );
});

test('a canteen without slots returns an empty slot list', function () {
    $canteen = Canteen::factory()->create();
    $canteen->tables()->create(['code' => 'M-01', 'seat_count' => 4]);

    $this->get('/canteens/'.$canteen->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('canteen.slots', 0)
            ->has('canteen.tables', 1)
        );
});

test('archived canteens return 404 on the detail page', function () {
    $canteen = Canteen::factory()->inactive()->create();

    $this->get('/canteens/'.$canteen->id)->assertNotFound();
});

test('a missing canteen returns 404', function () {
    $this->get('/canteens/9999')->assertNotFound();
});
