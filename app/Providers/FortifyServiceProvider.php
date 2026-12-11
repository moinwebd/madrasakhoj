<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Fortify — representative login + forgot password (the public /login).
 *
 * Password reset is ON (config/fortify.php) so representatives can
 * recover a forgotten password by email. Registration lives at
 * /nibondhon (RepRegistrationController), NOT in Fortify. No
 * two-factor (removed at Moin's request), no passkeys.
 *
 * Fortify handles bcrypt password checking, session regeneration
 * on login, and login throttling/lockout (5 attempts per minute
 * per email+IP, then HTTP 429). Reset-link requests get the same
 * 5-per-minute throttle (see 'password-reset' limiter below).
 *
 * Fortify's own routes are NOT used: Fortify::ignoreRoutes() is
 * called in register() (it must run before the package provider
 * boots) and the auth routes are registered explicitly in
 * routes/web.php — that is the only way to put a throttle on
 * Fortify's reset routes, which ship without one.
 *
 * Admins are REJECTED here: the Super Admin logs in only at the
 * dedicated admin login page (the ADMIN_PATH slug root). An admin
 * who knows their own password gets a message pointing them to
 * that separate page — the admin URL itself is never printed.
 * (An admin CAN still reset a forgotten password through the
 * same email flow — it proves ownership via email access — and
 * then logs in at the admin page, not at /login.)
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Do not let Fortify register its own routes — routes/web.php
        // registers them explicitly (with the reset throttle).
        Fortify::ignoreRoutes();

        // Role-aware post-login redirect (see LoginResponse):
        // representatives land on /protinidhi, pending registrations
        // on /protinidhi/apekkha, plain users on the homepage.
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);

        // No account enumeration: the "forgot password" answer is
        // IDENTICAL whether the email exists or not — both the
        // successful and the failed response show the same generic
        // "link sent if an account exists" message.
        $this->app->singleton(SuccessfulPasswordResetLinkRequestResponseContract::class, PasswordResetLinkResponse::class);
        $this->app->singleton(FailedPasswordResetLinkRequestResponseContract::class, PasswordResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView('auth.reset-password');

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

        // Forgotten-password reset uses the same strong rule as
        // registration: at least 8 characters, letters and numbers.
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        // Reset-link requests: 5 per minute per email+IP, then 429.
        // (The password broker ALSO refuses a new token for the same
        // email within 60 seconds — config/auth.php 'throttle'.)
        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}
