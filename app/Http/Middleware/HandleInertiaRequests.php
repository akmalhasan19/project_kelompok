<?php

namespace App\Http\Middleware;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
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
                'user' => fn (): ?array => $user !== null ? $this->authUserPayload($user) : null,
                'assigned_canteen_ids' => fn (): array => $user !== null && $user->can('canteen.verify')
                    ? $user->assignedCanteens()->pluck('canteens.id')->all()
                    : [],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
            'unreadNotificationsCount' => fn (): int => $user !== null && $this->hasNotificationsTable()
                ? Notification::cachedUnreadCountFor($user->getKey())
                : 0,
            'app' => Inertia::once(fn (): array => [
                'name' => config('app.name'),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
            ]),
            'preferences' => [
                'theme' => fn (): string => $user instanceof User
                    ? ($user->theme_preference ?? 'light')
                    : 'light',
            ],
         ];
    }

    /**
     * Payload pengguna terautentikasi untuk shared prop `auth.user`.
     *
     * Relasi Spatie dimuat sekaligus (eager) agar `roleNames()` dan
     * `permissionNames()` tidak memicu query berantai per peran.
     *
     * @return array<string, mixed>
     */
    private function authUserPayload(User $user): array
    {
        $user->loadMissing(['roles.permissions', 'permissions']);

        return [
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
