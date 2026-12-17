<?php

namespace App\Http\Controllers;

/**
 * Public static pages (Privacy Policy, About) — no auth, indexable.
 * Content lives in lang/{locale}/pages.php so both languages stay
 * in step; the views only loop over sections.
 */
class PageController extends Controller
{
    public function privacy()
    {
        return view('pages.privacy');
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function about()
    {
        return view('pages.about', [
            'madrasahCount' => \App\Models\Madrasah::where('verified', true)->count(),
        ]);
    }
}
