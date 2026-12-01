<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    expect(User::where('email', 'test@example.com')->exists())->toBeTrue();
});

test('new users can register with nim_nip', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->post('/register', [
        'name' => 'Mahasiswa Baru',
        'email' => 'mahasiswa@campusspace.test',
        'nim_nip' => '2024001234',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'mahasiswa@campusspace.test')->firstOrFail();

    expect($user->nim_nip)->toBe('2024001234')
        ->and($user->hasRole('User'))->toBeTrue()
        ->and($user->can('facility.manage'))->toBeFalse();
});

test('registration rejects duplicate email', function () {
    User::factory()->create(['email' => 'duplikat@campusspace.test']);

    $this->post('/register', [
        'name' => 'Duplikat',
        'email' => 'duplikat@campusspace.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
