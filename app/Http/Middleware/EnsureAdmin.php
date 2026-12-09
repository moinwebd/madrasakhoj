<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin-only gate for /admin. Runs after the 'auth' middleware, so the
 * user is always authenticated here; we only check the is_admin flag.
 * Guests never reach this middleware — 'auth' redirects them to /login.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_admin) {
            abort(403, 'এই পাতাটি শুধু অ্যাডমিনের জন্য।');
        }

        return $next($request);
    }
}
