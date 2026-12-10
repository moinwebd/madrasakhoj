<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', __('ui.admin.dashboard') . ' — ' . __('ui.nav.admin'))</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Same font stack as the public layout: Hind Siliguri for Bengali,
         Manrope for the Latin brand line. Same Google Fonts hosts, so
         the CSP already allows them (see SecurityHeaders). --}}
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-paper font-sans text-ink">
    {{-- Mobile sidebar overlay --}}
    <div data-admin-overlay class="admin-overlay hidden" aria-hidden="true"></div>

    {{-- Sidebar: fixed on desktop, off-canvas on mobile. --}}
    <aside data-admin-sidebar id="admin-sidebar" class="admin-sidebar" aria-label="{{ __('ui.admin.panel') }}">
        <div class="flex items-center gap-3 border-b border-emerald-900 px-4 py-3.5">
            <img src="{{ asset('images/icon-192.png') }}" alt="" width="36" height="36" decoding="async" class="h-9 w-9 rounded-lg bg-white p-0.5">
            {{-- .logo-bengali sets the dark-green brand color; text-white
                 overrides it here because the sidebar is dark emerald
                 (Tailwind utilities beat @layer components). The
                 secondary line stays the Bengali "অ্যাডমিন প্যানেল"
                 label, not the English domain, so .logo-english
                 (Manrope, Latin only) does not apply to it. --}}
            <span>
                <span class="logo-bengali block text-white">{{ __('ui.site_name') }}</span>
                <span class="block text-[11px] font-semibold tracking-wide text-emerald-300">{{ __('ui.admin.panel') }}</span>
            </span>
            <button type="button" data-admin-sidebar-close aria-label="{{ __('ui.admin.close_menu') }}" class="ml-auto inline-flex h-10 w-10 items-center justify-center rounded-lg text-emerald-100 hover:bg-emerald-900 lg:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 pb-4" aria-label="{{ __('ui.admin.panel') }}">
            @include('admin.partials.sidebar')
        </nav>

        <div class="border-t border-emerald-900 p-3">
            <a href="{{ route('home') }}" class="admin-link">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                {{ __('ui.admin.view_site') }}
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="admin-link w-full text-left">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    {{ __('ui.nav.logout') }}
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Compact top header --}}
        <header class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
            <div class="flex items-center gap-2 px-4 py-3">
                <button type="button" data-admin-sidebar-toggle aria-expanded="false" aria-controls="admin-sidebar" aria-label="{{ __('ui.common.menu') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-emerald-950 ring-1 ring-line hover:bg-emerald-50 lg:hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-6 w-6" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>

                {{-- Breadcrumb: Admin / current page --}}
                <nav aria-label="Breadcrumb" class="min-w-0 text-sm">
                    <ol class="flex min-w-0 items-center gap-1.5">
                        <li class="shrink-0"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 hover:underline">{{ __('ui.nav.admin') }}</a></li>
                        @hasSection('admin_heading')
                            <li aria-hidden="true" class="shrink-0 text-stone-600">/</li>
                            <li class="truncate font-semibold text-stone-600">@yield('admin_heading')</li>
                        @endif
                    </ol>
                </nav>

                <div class="ml-auto flex shrink-0 items-center gap-1.5">
                    @auth
                        @php($unreadCount = auth()->user()->unreadNotifications()->count())
                        <a href="{{ route('notifications.index') }}" aria-label="{{ __('ui.nav.notifications') }}" class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl text-emerald-950 ring-1 ring-line hover:bg-emerald-50">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                            @if($unreadCount > 0)
                                <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-xs font-semibold text-emerald-950">{{ $unreadCount }}</span>
                            @endif
                        </a>
                        {{-- Admin profile menu --}}
                        <div class="relative">
                            <button type="button" data-admin-menu-toggle aria-expanded="false" aria-haspopup="true" class="flex h-11 items-center gap-2 rounded-xl px-2 py-1 ring-1 ring-line hover:bg-emerald-50">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-800 text-sm font-bold text-white" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                                <span class="hidden max-w-32 truncate text-sm font-semibold text-emerald-950 sm:block">{{ auth()->user()->name }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden h-4 w-4 text-stone-500 sm:block" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div data-admin-menu class="absolute right-0 z-40 mt-2 hidden w-56 rounded-2xl bg-white p-2 shadow-[0_8px_24px_rgba(58,69,60,0.16)] ring-1 ring-line" role="menu">
                                <p class="px-3 py-2 text-sm">
                                    <span class="block font-semibold text-emerald-950">{{ auth()->user()->name }}</span>
                                    <span class="block truncate text-xs text-stone-500">{{ auth()->user()->email }}</span>
                                </p>
                                <a href="{{ route('home') }}" class="nav-link flex" role="menuitem">{{ __('ui.admin.view_site') }}</a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="nav-link w-full text-left" role="menuitem">{{ __('ui.nav.logout') }}</button>
                                </form>
                            </div>
                        </div>
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:py-8">
            @if(session('success'))
                <p class="flash-success" role="status">{{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p class="flash-error" role="alert">{{ session('error') }}</p>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
