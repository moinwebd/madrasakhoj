<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Representative-only gate for /protinihi. Runs after 'auth', so the
 * user is always authenticated here; we only check for at least one
 * APPROVED representative link. Guests never reach this middleware —
 * 'auth' redirects them to /login. Logged-in users without a link
 * get a 403 (they are not representatives).
 */
class EnsureRepresentative
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isRepresentative()) {
            abort(403, 'এই পাতাটি শুধু মাদ্রাসার প্রতিনিধির জন্য।');
        }

        return $next($request);
    }
}
