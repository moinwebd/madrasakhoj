<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Full titles are passed as-is: SEO pages (e.g. "ময়মনসিংহের মাদ্রাসা |
         MadrasaKhoj") must not get a site-name suffix appended. --}}
    <title>@yield('title', __('ui.seo.site_title'))</title>
    <meta name="description" content="@yield('meta_description', __('ui.seo.site_desc'))">
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', __('ui.seo.site_title'))))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', __('ui.seo.site_desc'))))">
    @hasSection('og_url')
        <meta property="og:url" content="@yield('og_url')">
    @endif
    {{-- OG/Twitter image: the square MadrasaKhoj logo is the fallback for
         every page (no per-madrasah images exist yet — never invent one).
         A page may override via @section('og_image', ...) in future. --}}
    <meta property="og:image" content="@yield('og_image', asset('images/favicon.png'))">
    <meta property="og:image:alt" content="@yield('og_image_alt', __('ui.seo.site_title'))">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="@yield('og_image', asset('images/favicon.png'))">
    <meta name="twitter:image:alt" content="@yield('og_image_alt', __('ui.seo.site_title'))">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}">
    {{-- PWA: installable on the home screen (manifest + theme color). --}}
    <meta name="theme-color" content="#065f46">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-emerald-50/60 font-sans text-stone-800">
    <header class="bg-emerald-900 text-white">
        <div class="mx-auto max-w-6xl px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-bold tracking-tight"><img src="{{ asset('images/logo.png') }}" alt="{{ __('ui.site_name') }}" width="40" height="40" decoding="async" class="h-10 w-10">{{ __('ui.site_name') }}</a>
            <nav class="flex flex-wrap items-center gap-4 text-sm sm:gap-6 sm:text-base">
                <a href="{{ route('madrasahs.index') }}" class="hover:underline">{{ __('ui.nav.search_madrasahs') }}</a>
                <a href="{{ route('favorites.index') }}" class="hover:underline">{{ __('ui.nav.favorites') }}</a>
                <a href="{{ route('jobs.index') }}" class="hover:underline">{{ __('ui.nav.jobs') }}</a>
                <a href="{{ route('notices.index') }}" class="hover:underline">{{ __('ui.nav.notices') }}</a>
                <a href="{{ route('submissions.create') }}" class="hover:underline">{{ __('ui.nav.submit_madrasah') }}</a>
                @auth
                    @php($unreadCount = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('notifications.index') }}" data-unread-count="{{ $unreadCount }}" aria-label="{{ __('ui.nav.notifications') }}" class="relative inline-flex items-center gap-1 hover:underline">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        <span class="hidden sm:inline">{{ __('ui.nav.notifications') }}</span>
                        @if($unreadCount > 0)
                            <span class="absolute -top-2 -right-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-xs font-bold text-emerald-950">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="hover:underline">{{ __('ui.nav.admin') }}</a>
                    @endif
                    @if(auth()->user()->isRepresentative())
                        <a href="{{ route('rep.dashboard') }}" class="hover:underline">{{ __('ui.nav.rep_dashboard') }}</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="hover:underline">{{ __('ui.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:underline">{{ __('ui.nav.login') }}</a>
                @endauth
                {{-- Language switcher: session/cookie based, no URL change. --}}
                <form action="{{ route('locale.switch') }}" method="POST" class="inline-flex items-center gap-1 rounded-full bg-emerald-800 px-1 py-1 text-xs font-semibold">
                    @csrf
                    <button type="submit" name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'rounded-full bg-amber-400 px-2 py-1 text-emerald-950' : 'px-2 py-1 text-emerald-100 hover:text-white' }}">বাংলা</button>
                    <button type="submit" name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'rounded-full bg-amber-400 px-2 py-1 text-emerald-950' : 'px-2 py-1 text-emerald-100 hover:text-white' }}">English</button>
                </form>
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
            <p class="font-semibold text-emerald-900">{{ __('ui.site_name') }} — madrasakhoj.com</p>
            <p>{{ __('ui.footer.tagline') }}</p>
        </div>
    </footer>
</body>
</html>
