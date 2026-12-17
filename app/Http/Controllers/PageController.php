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

    public function contactStore(\Illuminate\Http\Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
            'website' => ['nullable', 'string', 'max:0'], // honeypot
        ]);

        \Illuminate\Support\Facades\Mail::to('support@madrasakhoj.com')
            ->queue(new \App\Mail\ContactMessageMail($data['name'], $data['email'], $data['subject'], $data['message']));

        return back()->with('status', __('pages.contact.sent'));
    }

    public function about()
    {
        return view('pages.about', [
            'madrasahCount' => \App\Models\Madrasah::where('verified', true)->count(),
        ]);
    }
}
