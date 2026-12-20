<?php

use App\Models\User;

test('logged in user theme preference is stored in the account', function () {
    $user = User::factory()->create(['theme_preference' => 'light']);

    $this->actingAs($user)
        ->post(route('preferences.theme'), ['theme' => 'dark'])
        ->assertRedirect();

    expect($user->fresh()->theme_preference)->toBe('dark');
});

test('invalid theme value is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('preferences.theme'), ['theme' => 'ungu'])
        ->assertSessionHasErrors('theme');

    expect($user->fresh()->theme_preference)->not->toBe('ungu');
});

test('guest theme request does not fail', function () {
    $this->post(route('preferences.theme'), ['theme' => 'dark'])
        ->assertRedirect();
});
