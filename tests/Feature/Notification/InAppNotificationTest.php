<?php

use App\Models\Notification;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();

    $this->user = User::factory()->user()->create();
    $this->otherUser = User::factory()->user()->create();
});

test('notification service stores one notification per unique event key (idempotent)', function () {
    $service = app(NotificationService::class);

    $first = $service->notify(
        recipient: $this->user,
        eventKey: 'reservation:100:approved:user:'.$this->user->id,
        type: 'reservation_approved',
        title: 'Reservasi Disetujui',
        body: 'Reservasi Anda telah disetujui.',
        sendEmail: false,
    );

    $second = $service->notify(
        recipient: $this->user,
        eventKey: 'reservation:100:approved:user:'.$this->user->id,
        type: 'reservation_approved',
        title: 'Reservasi Disetujui',
        body: 'Reservasi Anda telah disetujui.',
        sendEmail: false,
    );

    expect($first->id)->toBe($second->id)
        ->and(Notification::query()->count())->toBe(1);
});

test('a user can view, filter unread, and mark their notifications as read', function () {
    $service = app(NotificationService::class);

    $n1 = $service->notify(
        recipient: $this->user,
        eventKey: 'test:notif:1',
        type: 'reservation_created',
        title: 'Notif 1',
        body: 'Isi 1',
        sendEmail: false,
    );
    $n2 = $service->notify(
        recipient: $this->user,
        eventKey: 'test:notif:2',
        type: 'reservation_approved',
        title: 'Notif 2',
        body: 'Isi 2',
        sendEmail: false,
    );
    $n2->markAsRead();

    $otherNotif = $service->notify(
        recipient: $this->otherUser,
        eventKey: 'test:notif:other',
        type: 'reservation_created',
        title: 'Milik User Lain',
        body: 'Tidak boleh tampil',
        sendEmail: false,
    );

    $this->actingAs($this->user)
        ->get(route('notifications.index', ['unread' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Notifications/Index')
            ->where('unreadCount', 1)
            ->has('notifications.data', 1)
            ->where('notifications.data.0.id', $n1->id)
        );

    $this->actingAs($this->user)
        ->postJson(route('notifications.read', $n1))
        ->assertOk()
        ->assertJsonPath('read', true);

    expect($n1->fresh()->read_at)->not->toBeNull();

    // Cannot mark another user's notification
    $this->actingAs($this->user)
        ->postJson(route('notifications.read', $otherNotif))
        ->assertForbidden();
});
