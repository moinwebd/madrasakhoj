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
        // 'admin' = logged in + is_admin flag; used on all /admin routes.
        // 'rep' = logged in + at least one approved representative link;
        // used on all /protinihi (representative portal) routes.
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'rep' => \App\Http\Middleware\EnsureRepresentative::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
