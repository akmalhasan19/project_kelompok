<?php

use Inertia\Testing\AssertableInertia as Assert;

test('homepage responds with 200 and renders CampusSpace Inertia Home page', function () {
    $response = $this->get('/');

    $response->assertStatus(200)
        ->assertSee('CampusSpace')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('app.name', 'CampusSpace')
            ->where('app.timezone', 'Asia/Jakarta')
            ->where('app.locale', 'id')
        );
});

test('health check endpoint responds with 200', function () {
    $response = $this->get('/up');

    $response->assertStatus(200);
});

test('application configuration uses id locale and Asia/Jakarta timezone', function () {
    expect(config('app.name'))->toBe('CampusSpace')
        ->and(config('app.locale'))->toBe('id')
        ->and(config('app.fallback_locale'))->toBe('id')
        ->and(config('app.faker_locale'))->toBe('id_ID')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');
});
