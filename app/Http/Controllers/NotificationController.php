<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daftar notifikasi in-app milik pengguna dan aksi tandai dibaca.
 */
class NotificationController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request): Response
    {
        $user = $request->user();
        $onlyUnread = $request->boolean('unread');

        $query = Notification::query()
            ->where('user_id', $user->getKey())
            ->with('reservation:id,code,status')
            ->latest('created_at');

        if ($onlyUnread) {
            $query->unread();
        }

        $notifications = $query
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Notification $item): array => [
                'id' => $item->getKey(),
                'type' => $item->type,
                'title' => $item->title,
                'body' => $item->body,
                'url' => $item->url,
                'is_read' => $item->read_at !== null,
                'read_at_local' => $item->read_at !== null
                    ? $item->read_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                    : null,
                'created_at_local' => $item->created_at
                    ?->setTimezone(self::LOCAL_TIMEZONE)
                    ->format('d M Y, H:i').' WIB',
                'reservation_code' => $item->reservation?->code,
            ]);

        $unreadCount = Notification::query()
            ->where('user_id', $user->getKey())
            ->unread()
            ->count();

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filters' => [
                'unread' => $onlyUnread,
            ],
        ]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->getKey(), 403);

        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['read' => true]);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        Notification::query()
            ->where('user_id', $request->user()->getKey())
            ->unread()
            ->update(['read_at' => now()]);

        // Update massal tidak memicu Eloquent model event, jadi cache-nya dilepas eksplisit.
        Notification::forgetUnreadCountCache($request->user()?->getKey());

        if ($request->expectsJson()) {
            return response()->json(['read' => true]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
