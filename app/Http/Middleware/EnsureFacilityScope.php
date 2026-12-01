<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFacilityScope
{
    /**
     * Pastikan aktor berwenang mengelola fasilitas.
     *
     * Scope per fasilitas (manager hanya untuk gedung yang di-assign) akan
     * dipersempit oleh policy begitu data penugasan tersedia pada fase F02.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->hasRole('Admin') || $user->can('manage-facility'))) {
            return $next($request);
        }

        abort(403, 'Anda tidak memiliki akses ke fasilitas ini.');
    }
}
