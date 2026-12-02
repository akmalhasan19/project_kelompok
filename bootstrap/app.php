<?php

use App\Exceptions\BookingConflictException;
use App\Exceptions\ReservationTransitionException;
use App\Http\Middleware\EnsureFacilityScope;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render mengakhiri TLS di load balancer; percayai header X-Forwarded-*
        // agar Laravel menghasilkan URL dan cookie HTTPS.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'facility.scope' => EnsureFacilityScope::class,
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
