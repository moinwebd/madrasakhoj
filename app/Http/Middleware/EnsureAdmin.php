<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin-only gate — the ONLY guard on the admin route group (there
 * is deliberately no 'auth' middleware there). Guests never get a
 * login redirect here: everyone who is not a logged-in admin (guest
 * or plain user) gets a 404. $request->user() works without 'auth'
 * because the web group already started the session. Hiding the
 * panel's existence is a layer only; the real security is this
 * check plus login throttling and roles.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_admin) {
            abort(404);
        }

        return $next($request);
    }
}
