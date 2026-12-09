<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Full titles are passed as-is: SEO pages (e.g. "ময়মনসিংহের মাদ্রাসা |
         MadrasaKhoj") must not get a site-name suffix appended. --}}
    <title>@yield('title', 'মাদ্রাসাখোঁজ — বাংলাদেশের মাদ্রাসা এক জায়গায়')</title>
    <meta name="description" content="@yield('meta_description', 'বাংলাদেশের সব মাদ্রাসার যাচাই করা তথ্য এক জায়গায় — নাম, ঠিকানা, ফোন, ধরন, স্তর ও ভর্তির তথ্য খুঁজুন।')">
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', 'মাদ্রাসাখোঁজ — বাংলাদেশের মাদ্রাসা এক জায়গায়')))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', 'বাংলাদেশের সব মাদ্রাসার যাচাই করা তথ্য এক জায়গায় — নাম, ঠিকানা, ফোন, ধরন, স্তর ও ভর্তির তথ্য খুঁজুন।')))">
    @hasSection('og_url')
        <meta property="og:url" content="@yield('og_url')">
    @endif
    {{-- OG/Twitter image: the square MadrasaKhoj logo is the fallback for
         every page (no per-madrasah images exist yet — never invent one).
         A page may override via @section('og_image', ...) in future. --}}
    <meta property="og:image" content="@yield('og_image', asset('images/favicon.png'))">
    <meta property="og:image:alt" content="@yield('og_image_alt', 'মাদ্রাসাখোঁজ — বাংলাদেশের মাদ্রাসা এক জায়গায়')">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="@yield('og_image', asset('images/favicon.png'))">
    <meta name="twitter:image:alt" content="@yield('og_image_alt', 'মাদ্রাসাখোঁজ — বাংলাদেশের মাদ্রাসা এক জায়গায়')">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-emerald-50/60 font-sans text-stone-800">
    <header class="bg-emerald-900 text-white">
        <div class="mx-auto max-w-6xl px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-bold tracking-tight"><img src="{{ asset('images/logo.png') }}" alt="মাদ্রাসাখোঁজ লোগো" width="40" height="40" decoding="async" class="h-10 w-10">মাদ্রাসাখোঁজ</a>
            <nav class="flex items-center gap-4 text-sm sm:gap-6 sm:text-base">
                <a href="{{ route('madrasahs.index') }}" class="hover:underline">মাদ্রাসা খুঁজুন</a>
                <a href="{{ route('favorites.index') }}" class="hover:underline">পছন্দের তালিকা</a>
                <a href="{{ route('jobs.index') }}" class="hover:underline">চাকরি</a>
                <a href="{{ route('notices.index') }}" class="hover:underline">নোটিশ</a>
                <a href="{{ route('submissions.create') }}" class="hover:underline">মাদ্রাসা জমা দিন</a>
                @auth
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="hover:underline">অ্যাডমিন</a>
                    @endif
                    @if(auth()->user()->isRepresentative())
                        <a href="{{ route('rep.dashboard') }}" class="hover:underline">প্রতিনিধি ড্যাশবোর্ড</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="hover:underline">লগআউট</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:underline">লগইন</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        @if(session('success'))
            <p class="mb-4 rounded-lg bg-green-100 px-4 py-3 font-semibold text-green-900">{{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p class="mb-4 rounded-lg bg-red-100 px-4 py-3 font-semibold text-red-900">{{ session('error') }}</p>
        @endif
        @yield('content')
    </main>

    <footer class="border-t border-emerald-100 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-6 text-sm text-stone-500">
            <p class="font-semibold text-emerald-900">মাদ্রাসাখোঁজ — madrasakhoj.com</p>
            <p>বাংলাদেশের মাদ্রাসার যাচাই করা তথ্য এক জায়গায়। যাচাই হয়নি এমন তথ্য খালি রাখা হয়, বানানো হয় না।</p>
        </div>
    </footer>
</body>
</html>
