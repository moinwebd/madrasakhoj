<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the app locale from the visitor's session (set by the language
 * switcher), falling back to the 'locale' cookie. Only 'bn' and 'en'
 * are accepted; anything else is ignored and Bengali (the default)
 * is used. No locale prefix is added to URLs, so existing SEO URLs
 * and canonicals stay unchanged.
 */
class SetLocale
{
    public const SUPPORTED = ['bn', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale') ?? $request->cookie('locale');

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.locale', 'bn');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
