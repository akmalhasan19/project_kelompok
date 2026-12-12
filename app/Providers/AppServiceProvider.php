<?php

namespace App\Providers;

use App\Listeners\ReservationNotificationListener;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\FacilityType;
use App\Models\Notification;
use App\Models\TimeSlot;
use App\Models\User;
use App\Policies\ReportPolicy;
use App\Services\CatalogCacheService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::define('verify-canteen', fn (User $user) => $user->can('canteen.verify'));
        Gate::define('audit.view', fn (User $user) => $user->checkPermissionTo('audit.view'));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(
            (int) config('booking.rate_limits.login', 10),
        )->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('availability', fn (Request $request) => Limit::perMinute(
            (int) config('booking.rate_limits.availability', 60),
        )->by($request->user()?->getKey() ?: $request->ip()));

        RateLimiter::for('bookings', fn (Request $request) => Limit::perMinute(
            (int) config('booking.rate_limits.bookings', (int) config('booking.rate_limit', 10)),
        )->by($request->user()?->getKey() ?: $request->ip()));

        RateLimiter::for('check-in', fn (Request $request) => Limit::perMinute(
            (int) config('booking.rate_limits.check_in', 15),
        )->by($request->user()?->getKey() ?: $request->ip()));

        RateLimiter::for('canteen-verify', fn (Request $request) => Limit::perMinute(
            (int) config('booking.rate_limits.canteen_verify', 60),
        )->by($request->user()?->getKey() ?: $request->ip()));

        RateLimiter::for('room-pass-verify', fn (Request $request) => Limit::perMinute(
            (int) config('booking.rate_limits.room_pass_verify', 60),
        )->by($request->ip()));

        Event::subscribe(ReservationNotificationListener::class);

        $this->registerCatalogCacheInvalidation();
        $this->registerNotificationCacheInvalidation();
    }

    /**
     * Invalidate cache katalog dan aturan fasilitas secara otomatis saat master data berubah.
     */
    private function registerCatalogCacheInvalidation(): void
    {
        $invalidateBuildings = static fn () => app(CatalogCacheService::class)->invalidateBuildings();
        Building::saved($invalidateBuildings);
        Building::deleted($invalidateBuildings);

        $invalidateTypes = static fn () => app(CatalogCacheService::class)->invalidateFacilityTypes();
        FacilityType::saved($invalidateTypes);
        FacilityType::deleted($invalidateTypes);

        $invalidateFacility = static fn (Facility $facility) => app(CatalogCacheService::class)->invalidateFacility((int) $facility->getKey());
        Facility::saved($invalidateFacility);
        Facility::deleted($invalidateFacility);

        $invalidateFacilityImage = static fn (FacilityImage $image) => app(CatalogCacheService::class)->invalidateFacility((int) $image->facility_id);
        FacilityImage::saved($invalidateFacilityImage);
        FacilityImage::deleted($invalidateFacilityImage);

        $invalidateCanteens = static fn () => app(CatalogCacheService::class)->invalidateCanteenCatalog();
        Canteen::saved($invalidateCanteens);
        Canteen::deleted($invalidateCanteens);
        CanteenTable::saved($invalidateCanteens);
        CanteenTable::deleted($invalidateCanteens);
        TimeSlot::saved($invalidateCanteens);
        TimeSlot::deleted($invalidateCanteens);
    }

    /**
     * Invalidate cache jumlah notifikasi belum dibaca saat notifikasi berubah.
     */
    private function registerNotificationCacheInvalidation(): void
    {
        $invalidateUnreadCount = static fn (Notification $notification) => Notification::forgetUnreadCountCache($notification->user_id);
        Notification::saved($invalidateUnreadCount);
        Notification::deleted($invalidateUnreadCount);
    }
}
