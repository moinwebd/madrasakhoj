<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Language switcher (বাংলা / English). Only 'bn' and 'en' are
 * accepted — anything else fails validation and the locale is left
 * unchanged. The choice is stored in the session and in a 1-year
 * cookie so it survives the session. URLs do not change: there is
 * no locale URL prefix, so canonicals and SEO URLs stay the same.
 */
class LocaleController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', SetLocale::SUPPORTED)],
        ]);

        $locale = $validated['locale'];

        session(['locale' => $locale]);

        return redirect()->back()
            ->withCookie(cookie('locale', $locale, 60 * 24 * 365));
    }
}
