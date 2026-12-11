<?php

namespace App\Http\Middleware;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    private static bool $notificationsTableChecked = false;

    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'nim_nip' => $user->nim_nip,
                    'avatar_path' => $user->avatar_path,
                    'avatar_url' => $user->avatarUrl(),
                    'email_verified_at' => $user->email_verified_at,
                    'roles' => $user->roleNames(),
                    'permissions' => $user->permissionNames(),
                ] : null,
                'assigned_canteen_ids' => fn (): array => $user !== null && $user->can('canteen.verify')
                    ? $user->assignedCanteens()->pluck('canteens.id')->all()
                    : [],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
            'unreadNotificationsCount' => fn () => $user && $this->hasNotificationsTable()
                ? Notification::query()->where('user_id', $user->getKey())->unread()->count()
                : 0,
            'app' => [
                'name' => config('app.name'),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
            ],
        ];
    }

    private function hasNotificationsTable(): bool
    {
        if (self::$notificationsTableChecked) {
            return true;
        }

        if (Schema::hasTable('notifications')) {
            self::$notificationsTableChecked = true;

            return true;
        }

        return false;
    }
}
