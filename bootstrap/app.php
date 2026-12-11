<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Security headers on every web response (see SecurityHeaders).
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            // Language (বাংলা / English) from session or cookie.
            \App\Http\Middleware\SetLocale::class,
        ]);
        // 'admin' = is_admin flag; used ALONE on all admin routes (which
        // live at the random ADMIN_PATH slug, not /admin). Guests are
        // redirected to /login (intended URL saved); logged-in
        // non-admins get a 404, so the panel stays hidden from reps.
        // There is no 'auth' middleware on those routes — the 'admin'
        // middleware handles the guest redirect itself.
        // 'rep' = logged in + at least one approved representative link;
        // used on all /protinidhi (representative portal) routes.
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'rep' => \App\Http\Middleware\EnsureRepresentative::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
