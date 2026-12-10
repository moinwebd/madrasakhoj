{{--
    Representative dashboard layout (redesign, 10 Dec 2026).

    Extends the public site layout, so the top header (logo + site
    navigation) is exactly the site header — the dashboard content
    starts BELOW it, never under it: the header is sticky and
    in-flow, and this layout adds no fixed element of its own.
    On desktop the sidebar is a sticky card beside the content;
    on mobile it is an off-canvas drawer (data-rep-sidebar, toggled
    from resources/js/app.js). Pages set rep_title / rep_subtitle /
    rep_content; the sidebar is shared (partials/sidebar).
--}}
@extends('layouts.app')

@section('content')
<div class="lg:flex lg:items-start lg:gap-6">
    {{-- Mobile drawer overlay --}}
    <div data-rep-overlay class="fixed inset-0 z-40 hidden bg-emerald-950/50 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar: off-canvas on mobile, sticky card on desktop. --}}
    <aside data-rep-sidebar id="rep-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col overflow-y-auto border-r border-line bg-white transition-transform duration-200 lg:sticky lg:top-24 lg:z-auto lg:h-fit lg:max-h-[calc(100vh-7rem)] lg:w-64 lg:shrink-0 lg:translate-x-0 lg:rounded-2xl lg:border lg:shadow-sm" aria-label="{{ __('ui.rep.dashboard') }}">
        <div class="flex items-center gap-3 border-b border-line px-4 py-3.5">
            <img src="{{ asset('images/icon-192.png') }}" alt="" width="36" height="36" decoding="async" class="h-9 w-9 rounded-lg bg-emerald-50 p-0.5 ring-1 ring-line">
            <span class="min-w-0">
                <span class="block truncate text-[15px] font-semibold text-emerald-950">{{ auth()->user()->name }}</span>
                <span class="block truncate text-xs text-stone-500">{{ auth()->user()->email }}</span>
            </span>
            <button type="button" data-rep-sidebar-close aria-label="{{ __('ui.admin.close_menu') }}" class="ml-auto inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-emerald-950 ring-1 ring-line hover:bg-emerald-50 lg:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 px-3 py-3" aria-label="{{ __('ui.rep.dashboard') }}">
            @include('representatives.partials.sidebar')
        </nav>

        <div class="border-t border-line p-3">
            <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-2.5 rounded-lg px-3 py-2 text-[15px] font-semibold text-stone-600 transition hover:bg-emerald-50 hover:text-emerald-900">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                {{ __('ui.admin.view_site') }}
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex min-h-11 w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[15px] font-semibold text-stone-600 transition hover:bg-emerald-50 hover:text-emerald-900">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    {{ __('ui.nav.logout') }}
                </button>
            </form>
        </div>
    </aside>

    {{-- Main content: never under the header, never under the sidebar. --}}
    <div class="min-w-0 flex-1">
        <div class="mb-4 flex items-start gap-3">
            <button type="button" data-rep-sidebar-toggle aria-expanded="false" aria-controls="rep-sidebar" aria-label="{{ __('ui.common.menu') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-950 ring-1 ring-line hover:bg-emerald-50 lg:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-6 w-6" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold text-emerald-950">@yield('rep_title')</h1>
                @hasSection('rep_subtitle')
                    <p class="mt-1 text-sm text-stone-500">@yield('rep_subtitle')</p>
                @endif
            </div>
        </div>
        @yield('rep_content')
    </div>
</div>
@endsection
