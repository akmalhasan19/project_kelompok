<?php

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('audit log service redacts sensitive fields recursively and stores actor and metadata', function () {
    $actor = User::factory()->create();
    $subject = User::factory()->create();

    $log = app(AuditLogService::class)->record(
        action: 'user.updated',
        subject: $subject,
        actor: $actor,
        oldValues: [
            'name' => 'Lama',
            'password' => 'rahasia-lama',
            'remember_token' => 'tok-123',
        ],
        newValues: [
            'name' => 'Baru',
            'password' => 'rahasia-baru',
            'token' => 'secret-token',
            'nested' => [
                'safe' => 'ok',
                'password_confirmation' => 'rahasia-baru',
                'api_key' => 'key-999',
            ],
        ],
    );

    expect($log->user_id)->toBe($actor->id)
        ->and($log->action)->toBe('user.updated')
        ->and($log->old_values)->toBe(['name' => 'Lama'])
        ->and($log->new_values)->toBe([
            'name' => 'Baru',
            'nested' => ['safe' => 'ok'],
        ]);
});
