<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Fortify — representative login only (the public /login).
 *
 * No password reset, no two-factor, no passkeys: config/fortify.php
 * has an empty 'features' array. Registration lives at /nibondhon
 * (RepRegistrationController), NOT in Fortify. Fortify handles
 * bcrypt password checking, session regeneration on login, and
 * login throttling/lockout (5 attempts per minute per email+IP,
 * then HTTP 429).
 *
 * Admins are REJECTED here: the Super Admin logs in only at the
 * dedicated admin login page (the ADMIN_PATH slug root). An admin
 * who knows their own password gets a message pointing them to
 * that separate page — the admin URL itself is never printed.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Role-aware post-login redirect (see LoginResponse):
        // representatives land on /protinihi, pending registrations
        // on /protinihi/apekkha, plain users on the homepage.
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input('email'))->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if ($user->is_admin) {
                throw ValidationException::withMessages([
                    'email' => __('ui.auth.admin_separate_login'),
                ]);
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}
