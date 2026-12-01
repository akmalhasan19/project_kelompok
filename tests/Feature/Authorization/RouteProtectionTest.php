<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('guests are redirected to login for private routes', function (string $uri) {
    $this->get($uri)->assertRedirect('/login');
})->with(['/dashboard', '/profile', '/admin', '/manager']);

test('guest area routes require authentication', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('regular users are forbidden from the admin area', function () {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

test('regular users are forbidden from the manager area', function () {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/manager')->assertForbidden();
});

test('managers are forbidden from the admin area', function () {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)->get('/admin')->assertForbidden();
});

test('managers can open the manager area', function () {
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager)->get('/manager')->assertOk();
});

test('admins can open both the admin and manager areas', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->actingAs($admin)->get('/manager')->assertOk();
});

test('authenticated users can open the dashboard', function () {
    $user = User::factory()->user()->create();

    $this->actingAs($user)->get('/dashboard')->assertOk();
});
