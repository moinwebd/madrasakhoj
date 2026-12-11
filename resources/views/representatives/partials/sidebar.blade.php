{{--
    Representative sidebar navigation. Every item is a real route;
    each opens its own page (nothing but the overview shows on the
    Overview page). Groups use <details> (no JS needed) and stay
    open when one of their pages is active. $madrasah is the
    madrasah this rep is currently viewing; $madrasahs is the list
    for the switcher (shown only when the rep manages more than one).
--}}
@php
    $m = $madrasah ?? null;
    $all = $madrasahs ?? collect();
    $linkBase = 'flex min-h-11 items-center gap-2.5 rounded-lg px-3 py-2 text-[15px] font-semibold text-stone-600 transition hover:bg-emerald-50 hover:text-emerald-900';
    $linkActive = 'bg-emerald-700 font-bold text-white hover:bg-emerald-700 hover:text-white';
    $groupLabel = 'mt-5 px-3 text-[11px] font-bold tracking-[0.14em] text-stone-600 uppercase';
    $madrasahOpen = request()->routeIs('rep.madrasah.*', 'rep.update-requests.*', 'rep.premium-requests.*');
    $contentOpen = request()->routeIs('rep.notices.*', 'rep.jobs.*');
    $accountOpen = request()->routeIs('rep.account.*');
@endphp

@if($all->count() > 1)
    <p class="{{ $groupLabel }} mt-1">{{ __('ui.rep.switch_madrasah') }}</p>
    <div class="mt-2 flex flex-wrap gap-1.5 px-1">
        @foreach($all as $item)
            <a href="{{ route('rep.dashboard', ['madrasah' => $item->id]) }}" class="{{ $m && $item->id === $m->id ? 'rounded-full bg-emerald-700 px-3 py-1 text-xs font-bold text-white' : 'rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-stone-600 hover:bg-emerald-50 hover:text-emerald-900' }}">{{ $item->displayName() }}</a>
        @endforeach
    </div>
@endif

<p class="{{ $groupLabel }} {{ $all->count() > 1 ? '' : 'mt-1' }}">{{ __('ui.rep.menu_overview') }}</p>
<a href="{{ route('rep.dashboard', $m ? ['madrasah' => $m->id] : []) }}" @class([$linkBase, $linkActive => request()->routeIs('rep.dashboard')]) @if(request()->routeIs('rep.dashboard')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
    {{ __('ui.rep.menu_overview') }}
</a>
{{-- Chat with the admin — one thread per madrasah, so the link
     opens the current (first) madrasah's thread; hidden when the
     rep has no madrasah yet. The badge counts the admin's
     messages this rep has not opened. --}}
@if($m)
    @php($chatUnread = \App\Models\Message::where('madrasah_id', $m->id)->unread()->fromAdmins()->count())
    <a href="{{ route('rep.chat.show', $m) }}" @class([$linkBase, $linkActive => request()->routeIs('rep.chat.*')]) @if(request()->routeIs('rep.chat.*')) aria-current="page" @endif>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span class="flex-1">{{ __('ui.rep.menu_chat') }}</span>
        @if($chatUnread > 0)<span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 text-xs font-bold text-emerald-950">{{ \App\Support\Numbers::format($chatUnread) }}</span>@endif
    </a>
@endif

@if($m)
    <p class="{{ $groupLabel }}">{{ __('ui.rep.menu_madrasah') }}</p>
    <details @if($madrasahOpen) open @endif>
        <summary class="{{ $linkBase }} cursor-pointer list-none [&::-webkit-details-marker]:hidden">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            <span class="flex-1">{{ $m->displayName() }}</span>
            <svg class="h-4 w-4 shrink-0 opacity-70" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="mt-1 ml-4 border-l border-line pl-2">
            <a href="{{ route('rep.madrasah.show', $m) }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.madrasah.show')]) @if(request()->routeIs('rep.madrasah.show')) aria-current="page" @endif>{{ __('ui.rep.menu_info') }}</a>
            <a href="{{ route('rep.update-requests.create', $m) }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.update-requests.create')]) @if(request()->routeIs('rep.update-requests.create')) aria-current="page" @endif>{{ __('ui.rep.menu_edit_profile') }}</a>
            <a href="{{ route('rep.update-requests.index', $m) }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.update-requests.index')]) @if(request()->routeIs('rep.update-requests.index')) aria-current="page" @endif>{{ __('ui.rep.menu_update_requests') }}</a>
            <a href="{{ route('rep.premium-requests.index', $m) }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.premium-requests.*')]) @if(request()->routeIs('rep.premium-requests.*')) aria-current="page" @endif>{{ __('ui.rep.menu_premium_requests') }}</a>
            <a href="{{ route('rep.madrasah.branding', $m) }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.madrasah.branding')]) @if(request()->routeIs('rep.madrasah.branding')) aria-current="page" @endif>{{ __('ui.rep.menu_branding') }}</a>
        </div>
    </details>

    <p class="{{ $groupLabel }}">{{ __('ui.rep.menu_content') }}</p>
    <details @if($contentOpen) open @endif>
        <summary class="{{ $linkBase }} cursor-pointer list-none [&::-webkit-details-marker]:hidden">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
            <span class="flex-1">{{ __('ui.rep.menu_content') }}</span>
            <svg class="h-4 w-4 shrink-0 opacity-70" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="mt-1 ml-4 border-l border-line pl-2">
            <a href="{{ route('rep.notices.index', $m) }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.notices.*')]) @if(request()->routeIs('rep.notices.*')) aria-current="page" @endif>{{ __('ui.rep.menu_notices') }}</a>
            <a href="{{ route('rep.jobs.index', $m) }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.jobs.*')]) @if(request()->routeIs('rep.jobs.*')) aria-current="page" @endif>{{ __('ui.rep.menu_jobs') }}</a>
        </div>
    </details>
@endif

<p class="{{ $groupLabel }}">{{ __('ui.rep.menu_account') }}</p>
<details @if($accountOpen) open @endif>
    <summary class="{{ $linkBase }} cursor-pointer list-none [&::-webkit-details-marker]:hidden">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span class="flex-1">{{ __('ui.rep.menu_account') }}</span>
        <svg class="h-4 w-4 shrink-0 opacity-70" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="mt-1 ml-4 border-l border-line pl-2">
        <a href="{{ route('rep.account.edit') }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.account.edit', 'rep.account.update')]) @if(request()->routeIs('rep.account.edit', 'rep.account.update')) aria-current="page" @endif>{{ __('ui.rep.menu_my_profile') }}</a>
        <a href="{{ route('rep.account.password') }}" @class([$linkBase, 'min-h-9 py-1.5 text-sm', $linkActive => request()->routeIs('rep.account.password*')]) @if(request()->routeIs('rep.account.password*')) aria-current="page" @endif>{{ __('ui.rep.menu_change_password') }}</a>
    </div>
</details>
