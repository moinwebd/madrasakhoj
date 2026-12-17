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
    <meta property="og:url" content="@yield('og_url', trim($__env->yieldContent('canonical', url()->current())))">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'bn_BD' }}">
    <meta property="og:locale:alternate" content="{{ app()->getLocale() === 'en' ? 'bn_BD' : 'en_US' }}">
    {{-- OG/Twitter image: the wide MadrasaKhoj lockup (1493x640) is the
         fallback for every page (no per-madrasah images exist yet — never
         invent one). A page may override via @section('og_image', ...). --}}
    <meta property="og:image" content="@yield('og_image', asset('images/og-default.jpg'))">
    <meta property="og:image:alt" content="@yield('og_image_alt', __('ui.seo.site_title'))">
    @unless(View::hasSection('og_image'))
        {{-- Dimensions/type describe the default 1200x630 JPG only;
             pages overriding og_image (madrasah cover/logo) omit them
             rather than claim wrong sizes. JPG for Facebook/WhatsApp
             preview reliability (WebP previews are inconsistent). --}}
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endunless
    <meta property="og:site_name" content="MadrasaKhoj">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', trim($__env->yieldContent('title', __('ui.seo.site_title'))))">
    <meta name="twitter:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', __('ui.seo.site_desc'))))">
    <meta name="twitter:image" content="@yield('og_image', asset('images/og-default.jpg'))">
    <meta name="twitter:image:alt" content="@yield('og_image_alt', __('ui.seo.site_title'))">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/icon-192.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=2">
    {{-- PWA: installable on the home screen (manifest + theme color). --}}
    <meta name="theme-color" content="#036D28">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    {{-- Bengali type: Hind Siliguri (Bengali + Latin) with Noto Sans
         Bengali as fallback; Manrope for the Latin brand line
         (madrasakhoj.com). Allowed by the CSP (fonts.googleapis.com /
         fonts.gstatic.com). System fonts remain the offline fallback. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink">
    @php
        $navLinks = [
            ['route' => 'madrasahs.index', 'label' => __('ui.nav.search_madrasahs'), 'active' => request()->routeIs('madrasahs.index', 'madrasahs.show', 'madrasahs.compare')],
            ['route' => 'favorites.index', 'label' => __('ui.nav.favorites'), 'active' => request()->routeIs('favorites.index')],
            ['route' => 'jobs.index', 'label' => __('ui.nav.jobs'), 'active' => request()->routeIs('jobs.index', 'jobs.show')],
            ['route' => 'notices.index', 'label' => __('ui.nav.notices'), 'active' => request()->routeIs('notices.index')],
            ['route' => 'blog.index', 'label' => __('ui.nav.blog'), 'active' => request()->routeIs('blog.*')],
            ['route' => 'submissions.create', 'label' => __('ui.nav.submit_madrasah'), 'active' => request()->routeIs('submissions.create', 'submissions.store')],
        ];
        // Unread notification count, computed once per page and reused
        // by both the desktop bell and the mobile menu below.
        $unreadCount = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
        $navBoards = cache()->remember('madrasah_boards', 3600, fn () => \App\Models\Madrasah::where('verified', true)
            ->whereNotNull('board')->distinct()->orderBy('board')->pluck('board')->all());
    @endphp
    <header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            {{-- Brand lockup: the full horizontal logo image (pin + Bengali
                 wordmark + madrasakhoj.com baked in). mix-blend-multiply
                 lets the image's pure-white background disappear into the
                 warm-white header instead of showing a white rectangle. --}}
            <a href="{{ route('home') }}" class="shrink-0">
                <img src="{{ asset('images/logo-lockup.webp') }}" alt="{{ __('ui.site_name') }}" width="900" height="289" decoding="async" class="h-11 w-auto sm:h-15">
            </a>

            {{-- Desktop navigation --}}
            <nav class="hidden items-center gap-1.5 lg:flex" aria-label="{{ __('ui.nav.main') }}">
                @foreach($navLinks as $link)
                    <a href="{{ route($link['route']) }}" @class(['nav-link', 'nav-link-active' => $link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
                @if($navBoards)
                    <details class="group relative">
                        <summary class="nav-link cursor-pointer list-none">{{ __('ui.nav.boards') }} ▾</summary>
                        <div class="absolute left-0 z-50 mt-1 w-72 rounded-xl border border-line bg-white p-2 shadow-lg">
                            @foreach($navBoards as $board)
                                <a href="{{ \App\Models\Madrasah::boardSlug($board) ? route('boards.show', \App\Models\Madrasah::boardSlug($board)) : route('madrasahs.index', ['board' => $board]) }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-emerald-50">{{ $board }}</a>
                            @endforeach
                        </div>
                    </details>
                @endif
            </nav>

            <div class="hidden items-center gap-2 lg:flex">
                @auth
                    <a href="{{ route('notifications.index') }}" aria-label="{{ __('ui.nav.notifications') }}" class="nav-link relative inline-flex items-center gap-1.5 @if(request()->routeIs('notifications.*')) nav-link-active @endif">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        <span class="sr-only">{{ __('ui.nav.notifications') }}</span>
                        @if($unreadCount > 0)
                            <span class="absolute -top-1.5 -right-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-xs font-semibold text-emerald-950">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="nav-link @if(request()->routeIs('admin.*')) nav-link-active @endif">{{ __('ui.nav.admin') }}</a>
                    @endif
                    @if(auth()->user()->isRepresentative())
                        <a href="{{ route('rep.dashboard') }}" class="nav-link @if(request()->routeIs('rep.*')) nav-link-active @endif">{{ __('ui.nav.rep_dashboard') }}</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="nav-link">{{ __('ui.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('rep.register') }}" class="btn-outline btn-sm">{{ __('ui.nav.register') }}</a>
                    <a href="{{ route('login') }}" class="btn-outline btn-sm">{{ __('ui.nav.login') }}</a>
                @endauth
                {{-- Language switcher: session/cookie based, no URL change. --}}
                <form action="{{ route('locale.switch') }}" method="POST" class="inline-flex items-center rounded-full bg-emerald-50 p-1 text-xs font-bold ring-1 ring-emerald-100">
                    @csrf
                    <button type="submit" name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'rounded-full bg-emerald-800 px-2.5 py-1 text-white' : 'px-2.5 py-1 text-emerald-800 hover:text-emerald-950' }}">বাংলা</button>
                    <button type="submit" name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'rounded-full bg-emerald-800 px-2.5 py-1 text-white' : 'px-2.5 py-1 text-emerald-800 hover:text-emerald-950' }}">English</button>
                </form>
            </div>

            {{-- Mobile menu button --}}
            <button type="button" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav" aria-label="{{ __('ui.common.menu') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-emerald-950 ring-1 ring-line hover:bg-emerald-50 lg:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-6 w-6" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>

        {{-- Mobile navigation panel: search CTA first, then grouped
             links (main menu / account), then the language switcher. --}}
        <nav id="mobile-nav" data-mobile-nav class="hidden border-t border-line bg-white px-4 py-4 lg:hidden" aria-label="{{ __('ui.nav.main') }}">
            <div class="flex flex-col gap-1">
                <a href="{{ route('madrasahs.index') }}" class="btn-gold w-full justify-center">{{ __('ui.nav.search_madrasahs') }}</a>
                <p class="eyebrow mt-4">{{ __('ui.nav.main') }}</p>
                @foreach($navLinks as $link)
                    <a href="{{ route($link['route']) }}" @class(['nav-link', 'nav-link-active' => $link['active']]) @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
                @if($navBoards)
                    <details>
                        <summary class="nav-link cursor-pointer list-none">{{ __('ui.nav.boards') }} ▾</summary>
                        <div class="ml-3 flex flex-col gap-1">
                            @foreach($navBoards as $board)
                                <a href="{{ \App\Models\Madrasah::boardSlug($board) ? route('boards.show', \App\Models\Madrasah::boardSlug($board)) : route('madrasahs.index', ['board' => $board]) }}" class="nav-link">{{ $board }}</a>
                            @endforeach
                        </div>
                    </details>
                @endif
                <div class="mt-3 flex flex-col gap-1 border-t border-line pt-3">
                @auth
                    <a href="{{ route('notifications.index') }}" class="nav-link flex items-center justify-between @if(request()->routeIs('notifications.*')) nav-link-active @endif">
                        <span>{{ __('ui.nav.notifications') }}</span>
                        @if($unreadCount > 0)
                            <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-xs font-semibold text-emerald-950">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="nav-link">{{ __('ui.nav.admin') }}</a>
                    @endif
                    @if(auth()->user()->isRepresentative())
                        <a href="{{ route('rep.dashboard') }}" class="nav-link">{{ __('ui.nav.rep_dashboard') }}</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="nav-link w-full text-left">{{ __('ui.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('rep.register') }}" class="nav-link">{{ __('ui.nav.register') }}</a>
                    <a href="{{ route('login') }}" class="nav-link">{{ __('ui.nav.login') }}</a>
                @endauth
                </div>
                <form action="{{ route('locale.switch') }}" method="POST" class="mt-3 inline-flex items-center self-start rounded-full bg-emerald-50 p-1 text-xs font-bold ring-1 ring-emerald-100">
                    @csrf
                    <button type="submit" name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'rounded-full bg-emerald-800 px-2.5 py-1 text-white' : 'px-2.5 py-1 text-emerald-800' }}">বাংলা</button>
                    <button type="submit" name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'rounded-full bg-emerald-800 px-2.5 py-1 text-white' : 'px-2.5 py-1 text-emerald-800' }}">English</button>
                </form>
            </div>
        </nav>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:py-8">
        @if(session('success'))
            <p class="flash-success" role="status">{{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p class="flash-error" role="alert">{{ session('error') }}</p>
        @endif
        @yield('content')
    </main>

    <footer class="border-t border-line bg-white">
        <div class="h-1 bg-amber-400" aria-hidden="true"></div>
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-8 px-4 py-8 sm:grid-cols-2 lg:grid-cols-12">
            {{-- 1. Brand --}}
            <div class="lg:col-span-3">
                <p>
                    <img src="{{ asset('images/logo-lockup.webp') }}" alt="{{ __('ui.site_name') }}" width="900" height="289" decoding="async" class="h-20 w-auto">
                </p>
                <p class="mt-3 max-w-xs text-base leading-relaxed text-stone-500">{{ __('ui.footer.tagline') }}</p>
            </div>
            {{-- 2. Explore — split into two sub-columns so the list
                 stays short instead of one tall stack. --}}
            <nav class="lg:col-span-4" aria-label="{{ __('ui.footer.explore') }}">
                <p class="text-xs font-bold tracking-[0.14em] text-emerald-700 uppercase">{{ __('ui.footer.explore') }}</p>
                <div class="mt-4 grid grid-cols-2 gap-4">
                    <ul class="space-y-2 text-base leading-relaxed">
                        <li><a href="{{ route('madrasahs.index') }}" class="footer-link">{{ __('ui.nav.search_madrasahs') }}</a></li>
                        <li><a href="{{ route('jobs.index') }}" class="footer-link">{{ __('ui.nav.jobs') }}</a></li>
                        <li><a href="{{ route('notices.index') }}" class="footer-link">{{ __('ui.nav.notices') }}</a></li>
                        <li><a href="{{ route('mohila.index') }}" class="footer-link">{{ __('ui.nav.mohila_madrasa') }}</a></li>
                        <li><a href="{{ route('ebtedayee.index') }}" class="footer-link">{{ __('ui.types.ebtedayee') }} {{ __('ui.site_name') === 'MadrasaKhoj' ? 'madrasahs' : 'মাদ্রাসা' }}</a></li>
                        <li><a href="{{ route('blog.index') }}" class="footer-link">{{ __('ui.nav.blog') }}</a></li>
                        <li><a href="{{ route('favorites.index') }}" class="footer-link">{{ __('ui.nav.favorites') }}</a></li>
                    </ul>
                    <ul class="space-y-2 text-base leading-relaxed">
                        <li><a href="{{ route('submissions.create') }}" class="footer-link">{{ __('ui.nav.submit_madrasah') }}</a></li>
                        <li><a href="{{ route('about.show') }}" class="footer-link">{{ __('ui.nav.about') }}</a></li>
                        <li><a href="{{ route('contact.show') }}" class="footer-link">{{ __('ui.nav.contact') }}</a></li>
                        <li><a href="{{ route('privacy.show') }}" class="footer-link">{{ __('ui.nav.privacy_policy') }}</a></li>
                        @guest
                            <li><a href="{{ route('rep.register') }}" class="footer-link">{{ __('ui.nav.register') }}</a></li>
                            <li><a href="{{ route('login') }}" class="footer-link">{{ __('ui.nav.login') }}</a></li>
                        @endguest
                    </ul>
                </div>
            </nav>
            {{-- 3. Contact / about the platform --}}
            <div class="lg:col-span-3">
                <p class="text-xs font-bold tracking-[0.14em] text-emerald-700 uppercase">{{ __('ui.footer.contact') }}</p>
                <p class="mt-4 text-base leading-relaxed text-stone-500">{{ __('ui.footer.about_text') }}</p>
                <p class="mt-3">
                    <a href="mailto:support@madrasakhoj.com" class="footer-link inline-flex items-center gap-1.5 font-semibold">
                        @include('partials.icon', ['name' => 'mail', 'class' => 'h-4 w-4'])
                        support@madrasakhoj.com
                    </a>
                </p>
                <p class="mt-2">
                    <a href="mailto:admin@madrasakhoj.com" class="footer-link inline-flex items-center gap-1.5 font-semibold">
                        @include('partials.icon', ['name' => 'mail', 'class' => 'h-4 w-4'])
                        admin@madrasakhoj.com
                    </a>
                </p>
            </div>
            {{-- 4. At a glance — real coverage only; the site has no
                 social accounts, so none are listed. --}}
            <div class="lg:col-span-2">
                <p class="text-xs font-bold tracking-[0.14em] text-emerald-700 uppercase">{{ __('ui.footer.quick') }}</p>
                <p class="mt-4 text-base leading-relaxed font-semibold text-stone-600">{{ __('ui.footer.coverage') }}</p>
                <p class="mt-2"><a href="https://www.facebook.com/madrasakhoj.bd" target="_blank" rel="noopener" class="footer-link inline-flex items-center gap-1.5 font-semibold">Facebook</a></p>
                <p class="mt-2 text-sm leading-relaxed text-stone-500">{{ __('ui.footer.started', ['count' => \App\Support\Numbers::format(cache()->remember('footer_madrasah_count', 3600, fn () => \App\Models\Madrasah::where('verified', true)->count()))]) }}</p>
            </div>
        </div>
        <div class="border-t border-line">
            <p class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-sm leading-relaxed text-stone-600"><span>{{ __('ui.site_name') }} — madrasakhoj.com</span><a href="{{ route('madrasahs.index') }}" class="font-semibold text-emerald-800 hover:text-emerald-900">{{ __('ui.common.all_madrasahs') }} →</a></p>
        </div>
    </footer>
</body>
</html>
