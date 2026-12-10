<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Dedicated Super Admin login — lives at the admin slug root
 * (GET /{ADMIN_PATH}), completely separate from the public /login.
 *
 * - GET /{slug} shows ONLY this login page (no redirect, no public
 *   nav links to it). A logged-in admin is sent to the dashboard.
 * - POST /{slug}/login authenticates email + password and requires
 *   an admin account (is_admin). Throttled at 5 attempts per minute
 *   per email+IP, exactly like Fortify's public login.
 * - Failures always show the same generic message — never whether
 *   the email exists or whether the account is an admin.
 */
class AdminAuthController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        if ($user?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        // A logged-in non-admin (rep or plain user) gets a 404, so
        // the panel stays hidden from them — only guests see the form.
        if ($user) {
            abort(404);
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $key = app(LoginRateLimiter::class)->throttleKeyFor($request);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            // A thrown ValidationException is rendered as a 302
            // redirect by the exception handler (its ->status() only
            // applies to JSON), so return the 429 redirect directly —
            // the same observable behaviour as Fortify's lockout.
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors(['email' => __('auth.throttle', ['seconds' => $seconds])])
                ->setStatusCode(429);
        }

        $user = \App\Models\User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password) || ! $user->is_admin) {
            RateLimiter::hit($key, 60);
            // Fire the Failed event so the admin audit trail
            // (AppServiceProvider) records the attempt — only admin
            // accounts are logged there; nothing is revealed to the
            // user, who always sees the same generic message.
            event(new Failed('web', $user, ['email' => $validated['email']]));
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended');
        if (is_string($intended) && $this->isAdminUrl($intended, $request->getHost())) {
            return redirect()->to($intended);
        }

        return redirect()->route('admin.dashboard');
    }

    /**
     * True when the URL's path is the admin panel or below it AND
     * the URL is on this host (relative, or an absolute URL to the
     * same host). url.intended is set server-side, but a host check
     * is cheap defense-in-depth: an absolute URL to another host
     * must never redirect an admin away after login.
     */
    private function isAdminUrl(string $url, ?string $host = null): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $prefix = '/'.config('admin.path');

        if ($path !== $prefix && ! str_starts_with($path, $prefix.'/')) {
            return false;
        }

        $urlHost = parse_url($url, PHP_URL_HOST);
        if ($urlHost === null || $urlHost === '') {
            return true;
        }

        return strtolower($urlHost) === strtolower($host ?? request()->getHost());
    }
}
