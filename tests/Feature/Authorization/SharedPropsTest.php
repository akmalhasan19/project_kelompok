<?php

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
        );
});

test('guests receive a null auth user', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user', null)
    );
});
