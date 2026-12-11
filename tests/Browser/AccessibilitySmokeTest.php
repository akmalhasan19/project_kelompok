<?php

use App\Models\Canteen;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CanteenSeeder;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RolePermissionSeeder::class,
        FacilitySeeder::class,
        CanteenSeeder::class,
    ]);
});

test('critical pages render cleanly across guest, user, manager, and admin flows', function () {
    $user = User::factory()->user()->create();
    $manager = User::factory()->manager()->create();
    $admin = User::factory()->admin()->create();

    $facility = Facility::query()->firstOrFail();
    $canteen = Canteen::query()->firstOrFail();
    $manager->managedFacilities()->attach($facility->id);

    $today = CarbonImmutable::now('Asia/Jakarta')->addDay()->setTime(10, 0);
    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => $today->toDateString(),
        'starts_at' => $today,
        'ends_at' => $today->addHour(),
    ]);

    // Guest flows
    $this->get(route('home'))->assertOk();
    $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Auth/Login'));
    $this->get(route('register'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Auth/Register'));
    $this->get(route('facilities.index'))->assertOk();
    $this->get(route('facilities.show', $facility))->assertOk();
    $this->get(route('canteens.index'))->assertOk();
    $this->get(route('canteens.show', $canteen))->assertOk();

    // User booking & check-in detail flow
    $this->actingAs($user)->get(route('bookings.create', ['resource_type' => 'interval', 'facility_id' => $facility->id]))->assertOk();
    $this->actingAs($user)->get(route('bookings.create', ['resource_type' => 'table_slot', 'canteen_id' => $canteen->id]))->assertOk();
    $this->actingAs($user)->get(route('bookings.index'))->assertOk();
    $this->actingAs($user)->get(route('bookings.show', $reservation))->assertOk();

    // Manager approval flow
    $this->actingAs($manager)->get(route('manager.index'))->assertOk();
    $this->actingAs($manager)->get(route('manager.reservations.index'))->assertOk();

    // Admin dashboard & reports flow
    $this->actingAs($admin)->get(route('admin.index'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Dashboard'));
    $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Reports'));
});

test('design system UI components and accessibility primitives are present and properly wired', function () {
    $uiFiles = [
        'resources/js/Components/UI/Button.jsx',
        'resources/js/Components/UI/BadgeStatus.jsx',
        'resources/js/Components/UI/Card.jsx',
        'resources/js/Components/UI/FormField.jsx',
        'resources/js/Components/UI/Modal.jsx',
        'resources/js/Components/UI/Toast.jsx',
        'resources/js/Components/UI/EmptyState.jsx',
        'resources/js/Components/UI/DataTable.jsx',
        'resources/js/Components/ResponsiveNav.jsx',
        'resources/js/Hooks/useFocus.js',
    ];

    foreach ($uiFiles as $file) {
        expect(file_exists(base_path($file)))->toBeTrue("Missing {$file}");
    }

    $appCss = (string) file_get_contents(base_path('resources/css/app.css'));
    expect($appCss)
        ->toContain('prefers-reduced-motion: reduce')
        ->toContain(':focus-visible')
        ->toContain('--color-primary')
        ->toContain('--radius-md');

    $appLayout = (string) file_get_contents(base_path('resources/js/Layouts/AppLayout.jsx'));
    expect($appLayout)
        ->toContain('href="#main-content"')
        ->toContain('id="main-content"')
        ->toContain('DesktopSidebar')
        ->toContain('MobileBottomNav')
        ->toContain('Toast');

    $modal = (string) file_get_contents(base_path('resources/js/Components/UI/Modal.jsx'));
    expect($modal)
        ->toContain('aria-modal="true"')
        ->toContain('useFocusTrap')
        ->toContain('role="dialog"');

    $formField = (string) file_get_contents(base_path('resources/js/Components/UI/FormField.jsx'));
    expect($formField)
        ->toContain('aria-describedby')
        ->toContain('aria-invalid');

    $timeGrid = (string) file_get_contents(base_path('resources/js/Components/Booking/TimeGrid.jsx'));
    expect($timeGrid)
        ->toContain('grid-cols-[92px_minmax(0,1fr)_minmax(0,1fr)]')
        ->toContain('h-11')
        ->toContain('ArrowRight');

    $dataTable = (string) file_get_contents(base_path('resources/js/Components/UI/DataTable.jsx'));
    expect($dataTable)
        ->toContain('md:hidden')
        ->toContain('hidden overflow-x-auto md:block');
});
