<?php

namespace App\Providers;

use App\Listeners\ReservationNotificationListener;
use App\Models\User;
use App\Policies\ReportPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-system', fn (User $user) => $user->hasRole('Admin'));
        Gate::define('manage-facility', fn (User $user) => $user->can('facility.manage'));
        Gate::define('view-reports', fn (User $user) => $user->can('report.view'));
        Gate::define('report.viewGlobal', [ReportPolicy::class, 'viewGlobal']);
        Gate::define('report.viewFacility', [ReportPolicy::class, 'viewFacility']);
        Gate::define('manage-users', fn (User $user) => $user->can('user.manage'));

        RateLimiter::for('bookings', fn (Request $request) => Limit::perMinute(
            (int) config('booking.rate_limit', 10),
        )->by($request->user()?->getKey() ?: $request->ip()));

        Event::subscribe(ReservationNotificationListener::class);
    }
}
