<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/profile')->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@students.untidar.ac.id',
            'phone' => '081234567890',
            'nim_nip' => '2024009999',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->name)->toBe('Test User')
        ->and($user->email)->toBe('test@students.untidar.ac.id')
        ->and($user->phone)->toBe('081234567890')
        ->and($user->nim_nip)->toBe('2024009999')
        ->and($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
            'nim_nip' => $user->nim_nip,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('password can be changed from the profile form with current password confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'nim_nip' => $user->nim_nip,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'current_password' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('password is not changed when confirmation does not match', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'nim_nip' => $user->nim_nip,
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
            'current_password' => 'password',
        ])
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('profile cannot change email outside the student domain', function () {
    $user = User::factory()->create();
    $originalEmail = $user->email;

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'name' => $user->name,
            'email' => 'pindah@gmail.com',
            'nim_nip' => $user->nim_nip,
        ])
        ->assertSessionHasErrors([
            'email' => 'Email wajib menggunakan domain @students.untidar.ac.id.',
        ])
        ->assertRedirect('/profile');

    expect($user->refresh()->email)->toBe($originalEmail);
});

test('profile requires NPM / NIM', function () {
    $user = User::factory()->create();
    $originalNimNip = $user->nim_nip;

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'nim_nip' => '',
        ])
        ->assertSessionHasErrors([
            'nim_nip' => 'NPM / NIM wajib diisi.',
        ])
        ->assertRedirect('/profile');

    expect($user->refresh()->nim_nip)->toBe($originalNimNip);
});
