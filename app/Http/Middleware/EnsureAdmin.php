<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin-only gate — the ONLY guard on the admin route group (there
 * is deliberately no 'auth' middleware there). Guests are sent to
 * the DEDICATED admin login page at the slug root (route
 * admin.login) with the intended URL saved, so after logging in
 * there they land back on the admin panel (see AdminAuthController).
 * The public /login is never used for admins. A logged-in user who
 * is NOT an admin still gets a 404, so the panel stays hidden from
 * representatives and plain users. $request->user() works without
 * 'auth' because the web group already started the session. Hiding
 * the panel's existence is a layer only; the real security is this
 * check plus login throttling and roles.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $request->user()->is_admin) {
            abort(404);
        }

        return $next($request);
    }
}
