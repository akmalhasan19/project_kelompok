<?php

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    $response->assertSessionHas('success');
});

test('verification status endpoint reports an unverified user', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->getJson(route('verification.status'))
        ->assertOk()
        ->assertJson(['verified' => false]);
});

test('verification status endpoint reports a verified user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('verification.status'))
        ->assertOk()
        ->assertJson(['verified' => true]);
});

test('verification status endpoint requires authentication', function () {
    $this->getJson(route('verification.status'))->assertUnauthorized();
});

test('email verifikasi memakai template Indonesia milik CampusSpace', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $user->sendEmailVerificationNotification();

    Notification::assertSentTo(
        $user,
        VerifyEmailNotification::class,
        function (VerifyEmailNotification $notification) use ($user) {
            $mail = $notification->toMail($user);
            $html = $mail->render();

            expect($mail->subject)->toBe('Verifikasi email CampusSpace Anda')
                ->and($html)->toContain('Verifikasi Alamat Email')
                ->and($html)->toContain('Yth. '.e($user->name))
                ->and($html)->toContain('alt="Logo CampusSpace"')
                ->and($html)->toContain($user->email)
                ->and($html)->toContain('/verify-email/');

            return true;
        }
    );
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
