<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Throttle kondisional untuk pencarian ketersediaan di katalog.
 *
 * Hanya request dengan window pencarian lengkap yang dihitung, memakai
 * bucket terpisah dari limiter `availability` pada endpoint grid.
 */
class ThrottleFacilitySearch
{
    /**
     * Tangani request katalog masuk.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $hasWindow = $request->filled('date')
            && $request->filled('starts_at')
            && $request->filled('ends_at')
            && $request->filled('participants');

        if (! $hasWindow) {
            return $next($request);
        }

        $key = 'facility-search:'.($request->user()?->getKey() ?: $request->ip());
        $limit = (int) config('booking.rate_limits.facility_search', 30);

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            abort(429);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
