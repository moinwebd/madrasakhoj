<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Representative-only gate for /protinidhi. Runs after 'auth', so the
 * user is always authenticated here; we only check for at least one
 * APPROVED representative link. Guests never reach this middleware —
 * 'auth' redirects them to /login. A registered user whose madrasah
 * is still awaiting a decision (or was rejected) is sent to the
 * "awaiting approval" page instead of a 403; logged-in users with
 * no link and no registration get a 403 (they are not
 * representatives).
 */
class EnsureRepresentative
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isRepresentative()) {
            if ($user && $user->latestRegistrationSubmission()) {
                return redirect()->route('rep.pending');
            }

            abort(403, 'এই পাতাটি শুধু মাদ্রাসার প্রতিনিধির জন্য।');
        }

        return $next($request);
    }
}
