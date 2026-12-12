<?php

use App\Models\Canteen;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('dashboard shares the authenticated user with roles and permissions only', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.id', $admin->id)
            ->where('auth.user.name', $admin->name)
            ->where('auth.user.email', $admin->email)
            ->where('auth.user.roles', ['Admin'])
            ->has('auth.user.permissions', count(RolePermissionSeeder::PERMISSIONS))
            ->where('auth.assigned_canteen_ids', [])
            ->missing('auth.user.password')
            ->missing('auth.user.remember_token')
            ->where('auth.user', fn ($user) => array_keys(collect($user)->all()) === [
                'id',
                'name',
                'email',
                'phone',
                'nim_nip',
                'avatar_path',
                'avatar_url',
                'email_verified_at',
                'roles',
                'permissions',
            ])
        );
});

test('regular user dashboard shares the User role without administrative permissions', function () {
    $user = User::factory()->user()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.roles', ['User'])
            ->where('auth.user.permissions', [])
            ->where('auth.assigned_canteen_ids', [])
        );
});

test('canteen staff dashboard shares the canteens they are assigned to', function () {
    $canteen = Canteen::factory()->create();
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($canteen);

    $this->actingAs($staff)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.roles', ['CanteenStaff'])
            ->where('auth.assigned_canteen_ids', [$canteen->id])
        );
});

test('dashboard shares static app props on first load', function () {
    $user = User::factory()->user()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('app.name', config('app.name'))
            ->where('app.timezone', config('app.timezone'))
            ->where('app.locale', config('app.locale'))
        );
});

test('partial reloads only send requested page props without shared auth or app props', function () {
    $manifest = public_path('build/manifest.json');

    if (! file_exists($manifest)) {
        $this->markTestSkipped('Vite manifest belum dibangun.');
    }

    $user = User::factory()->user()->create();

    $response = $this->actingAs($user)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => hash_file('xxh128', $manifest),
            'X-Inertia-Partial-Component' => 'Home',
            'X-Inertia-Partial-Data' => 'types',
        ])
        ->get('/')
        ->assertOk();

    $props = $response->json('props');

    expect($response->json('component'))->toBe('Home')
        ->and($props)->toHaveKey('types')
        ->and($props)->not->toHaveKey('auth')
        ->and($props)->not->toHaveKey('app')
        ->and($props)->not->toHaveKey('unreadNotificationsCount');
});

test('once app prop is omitted when the client excludes once props on a later visit', function () {
    $manifest = public_path('build/manifest.json');

    if (! file_exists($manifest)) {
        $this->markTestSkipped('Vite manifest belum dibangun.');
    }

    $user = User::factory()->user()->create();

    $response = $this->actingAs($user)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => hash_file('xxh128', $manifest),
            'X-Inertia-Except-Once-Props' => 'app',
        ])
        ->get('/')
        ->assertOk();

    $props = $response->json('props');

    expect($props)->toHaveKey('auth')
        ->and($props)->not->toHaveKey('app');
});

test('unread notifications count is cached and invalidated by notification model events', function () {
    $user = User::factory()->user()->create();

    $makeNotification = fn (string $eventKey): Notification => Notification::create([
        'user_id' => $user->id,
        'event_key' => $eventKey,
        'type' => 'test',
        'title' => 'Notifikasi Uji',
        'body' => 'Isi notifikasi uji.',
        'url' => '/notifications',
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 0));

    $bypassed = Notification::withoutEvents(fn (): Notification => $makeNotification('test:cache-bypassed'));

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 0));

    $notification = $makeNotification('test:cache-created');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 2));

    $notification->markAsRead();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 1));

    $bypassed->markAsRead();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 0));

    $deleted = $makeNotification('test:cache-deleted');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 1));

    $deleted->delete();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 0));
});

test('marking all notifications read clears the cached unread count', function () {
    $user = User::factory()->user()->create();

    Notification::create([
        'user_id' => $user->id,
        'event_key' => 'test:mark-all-read',
        'type' => 'test',
        'title' => 'Notifikasi Uji',
        'body' => 'Isi notifikasi uji.',
        'url' => '/notifications',
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 1));

    $this->actingAs($user)
        ->postJson(route('notifications.read-all'))
        ->assertOk()
        ->assertJsonPath('read', true);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotificationsCount', 0));
});

test('guests receive a null auth user', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user', null)
    );
});
