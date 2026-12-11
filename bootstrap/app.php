<?php

use App\Exceptions\BookingConflictException;
use App\Exceptions\ReservationTransitionException;
use App\Http\Middleware\EnsureFacilityScope;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ThrottleFacilitySearch;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

$isPhp86VendorCompatNoise = static function (int $level, string $message, string $file = ''): bool {
    if (PHP_VERSION_ID < 80600) {
        return false;
    }

    $normalizedFile = str_replace('\\', '/', $file);

    if (! str_contains($normalizedFile, '/vendor/')) {
        return false;
    }

    if ($level === E_DEPRECATED) {
        return true;
    }

    return $level === E_WARNING
        && str_contains($message, 'will be required in PHP 9.0');
};

if (PHP_VERSION_ID >= 80600) {
    $previousPreBootstrapHandler = set_error_handler(
        static function (int $level, string $message, string $file = '', int $line = 0) use (
            &$previousPreBootstrapHandler,
            $isPhp86VendorCompatNoise,
        ): bool {
            if ($isPhp86VendorCompatNoise($level, $message, $file)) {
                return true;
            }

            if ($previousPreBootstrapHandler !== null) {
                return $previousPreBootstrapHandler($level, $message, $file, $line) !== false;
            }

            return false;
        },
    );
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render mengakhiri TLS di load balancer; percayai header X-Forwarded-*
        // agar Laravel menghasilkan URL dan cookie HTTPS.
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: [
            'p10_tema',
        ]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'facility.scope' => EnsureFacilityScope::class,
            'facility-search.throttle' => ThrottleFacilitySearch::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Konflik booking dan transisi status selalu memakai kode dan pesan
        // yang aman tanpa membocorkan SQL (F05.T04.S04).
        $exceptions->render(function (BookingConflictException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'code' => $exception->conflictCode(),
                ], 409);
            }

            return back()->withErrors(['booking' => $exception->getMessage()])->withInput();
        });

        $exceptions->render(function (ReservationTransitionException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'code' => 'invalid_transition',
                ], 409);
            }

            return back()->withErrors(['booking' => $exception->getMessage()])->withInput();
        });
    })->create();

if (PHP_VERSION_ID >= 80600) {
    $app->singleton(HandleExceptions::class, static function () use ($isPhp86VendorCompatNoise): HandleExceptions {
        return new class($isPhp86VendorCompatNoise) extends HandleExceptions
        {
            public function __construct(private readonly Closure $isPhp86VendorCompatNoise) {}

            public function handleError($level, $message, $file = '', $line = 0): void
            {
                if (($this->isPhp86VendorCompatNoise)($level, (string) $message, (string) $file)) {
                    return;
                }

                parent::handleError($level, $message, $file, $line);
            }
        };
    });
}

return $app;
