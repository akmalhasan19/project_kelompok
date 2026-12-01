<?php

use App\Models\User;

test('users can logout and are redirected', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('guests cannot logout twice in the same session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/');

    $this->post('/logout')->assertRedirect('/login');
});
