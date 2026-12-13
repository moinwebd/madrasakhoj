{{--
    Admin sidebar navigation. Only links to features that actually exist —
    every item below is a real route (see routes/web.php). Counts come from
    the AdminSidebarComposer (AppServiceProvider) and are live database
    values, never hardcoded. Submenus use <details> (no JS needed) and
    stay open when one of their pages is active.
--}}
@php
    $counts = $adminNavCounts ?? [];
    $n = fn ($key) => (int) ($counts[$key] ?? 0);
    $dash = route('admin.dashboard');
    $mgmtOpen = request()->routeIs('admin.madrasahs.*', 'admin.verification.*', 'admin.update-requests.*', 'admin.cover-requests.*', 'admin.reports.*');
    $contentOpen = request()->routeIs('admin.notices.*', 'admin.jobs.*');
    $usersOpen = request()->routeIs('admin.representatives.*', 'admin.profile.*');
    $settingsOpen = request()->routeIs('admin.profile.*', 'admin.security.*');
@endphp

<p class="admin-group">{{ __('ui.admin.nav_dashboard') }}</p>
<a href="{{ route('admin.dashboard') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
    {{ __('ui.admin.menu_overview') }}
</a>
{{-- Chat inbox — one conversation per madrasah. The badge counts
     reps' messages the admin has not opened yet. --}}
<a href="{{ route('admin.chat.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.chat.*')]) @if(request()->routeIs('admin.chat.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    {{ __('ui.admin.menu_chat') }}
    @if($n('chatUnread') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('chatUnread')) }}</span>@endif
</a>

<p class="admin-group">{{ __('ui.admin.nav_madrasahs') }}</p>
<details class="admin-submenu" @if($mgmtOpen) open @endif>
    <summary class="admin-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        <span class="flex-1">{{ __('ui.admin.nav_madrasahs') }}</span>
        <svg class="admin-chevron h-4 w-4 shrink-0 opacity-70" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="admin-sub">
        <a href="{{ route('admin.madrasahs.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.madrasahs.index')]) @if(request()->routeIs('admin.madrasahs.index')) aria-current="page" @endif>
            {{ __('ui.admin.menu_all_madrasahs') }}
        </a>
        <a href="{{ route('admin.madrasahs.pending') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.madrasahs.pending')]) @if(request()->routeIs('admin.madrasahs.pending')) aria-current="page" @endif>
            {{ __('ui.admin.menu_pending') }}
            @if($n('submissions') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('submissions')) }}</span>@endif
        </a>
        <a href="{{ route('admin.madrasahs.approved') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.madrasahs.approved')]) @if(request()->routeIs('admin.madrasahs.approved')) aria-current="page" @endif>
            {{ __('ui.admin.menu_approved') }}
        </a>
        <a href="{{ route('admin.madrasahs.rejected') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.madrasahs.rejected')]) @if(request()->routeIs('admin.madrasahs.rejected')) aria-current="page" @endif>
            {{ __('ui.admin.menu_rejected') }}
        </a>
        <a href="{{ route('admin.madrasahs.claims') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.madrasahs.claims')]) @if(request()->routeIs('admin.madrasahs.claims')) aria-current="page" @endif>
            {{ __('ui.admin.menu_claims') }}
            @if($n('claims') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('claims')) }}</span>@endif
        </a>
        <a href="{{ route('admin.madrasahs.reports') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.madrasahs.reports', 'admin.reports.*')]) @if(request()->routeIs('admin.madrasahs.reports', 'admin.reports.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_reports') }}
            @if($n('reports') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('reports')) }}</span>@endif
        </a>
        <a href="{{ route('admin.verification.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.verification.index', 'admin.madrasahs.show')]) @if(request()->routeIs('admin.verification.index', 'admin.madrasahs.show')) aria-current="page" @endif>
            {{ __('ui.admin.verification_center') }}
            @if($n('unverified') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('unverified')) }}</span>@endif
        </a>
        <a href="{{ route('admin.update-requests.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.update-requests.*')]) @if(request()->routeIs('admin.update-requests.*')) aria-current="page" @endif>
            {{ __('ui.admin.update_requests') }}
            @if($n('updateRequests') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('updateRequests')) }}</span>@endif
        </a>
        <a href="{{ route('admin.cover-requests.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.cover-requests.*')]) @if(request()->routeIs('admin.cover-requests.*')) aria-current="page" @endif>
            {{ __('ui.admin.cover_requests') }}
            @if($n('coverRequests') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('coverRequests')) }}</span>@endif
        </a>
    </div>
</details>

<p class="admin-group">{{ __('ui.admin.nav_content') }}</p>
<details class="admin-submenu" @if($contentOpen) open @endif>
    <summary class="admin-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
        <span class="flex-1">{{ __('ui.admin.nav_content') }}</span>
        <svg class="admin-chevron h-4 w-4 shrink-0 opacity-70" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="admin-sub">
        <a href="{{ route('admin.notices.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.notices.*')]) @if(request()->routeIs('admin.notices.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_notices') }}
            @if($n('draftNotices') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('draftNotices')) }}</span>@endif
        </a>
        <a href="{{ route('admin.blog.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.blog.*')]) @if(request()->routeIs('admin.blog.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_blog') }}
        </a>
        <a href="{{ route('admin.jobs.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.jobs.*')]) @if(request()->routeIs('admin.jobs.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_jobs') }}
            @if($n('pendingJobs') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('pendingJobs')) }}</span>@endif
        </a>
    </div>
</details>

<p class="admin-group">{{ __('ui.admin.nav_users') }}</p>
<details class="admin-submenu" @if($usersOpen) open @endif>
    <summary class="admin-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-5a2 2 0 0 1-2-2 4 4 0 0 0-4 0 2 2 0 0 0-2 2v5"/><circle cx="12" cy="7" r="4"/><path d="M22 21v-5a2 2 0 0 0-2-2 4 4 0 0 0-3 1.87"/><path d="M2 21v-5a2 2 0 0 1 2-2 4 4 0 0 1 3 1.87"/></svg>
        <span class="flex-1">{{ __('ui.admin.nav_users') }}</span>
        <svg class="admin-chevron h-4 w-4 shrink-0 opacity-70" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="admin-sub">
        <a href="{{ route('admin.representatives.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.representatives.*')]) @if(request()->routeIs('admin.representatives.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_representatives') }}
        </a>
        <a href="{{ route('admin.profile.edit') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.profile.*')]) @if(request()->routeIs('admin.profile.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_admin_profile') }}
        </a>
    </div>
</details>

<p class="admin-group">{{ __('ui.admin.nav_settings') }}</p>
<details class="admin-submenu" @if($settingsOpen) open @endif>
    <summary class="admin-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
        <span class="flex-1">{{ __('ui.admin.nav_settings') }}</span>
        <svg class="admin-chevron h-4 w-4 shrink-0 opacity-70" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="admin-sub">
        <a href="{{ route('admin.profile.edit') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.profile.*')]) @if(request()->routeIs('admin.profile.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_account_settings') }}
        </a>
        <a href="{{ route('admin.security.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.security.*')]) @if(request()->routeIs('admin.security.*')) aria-current="page" @endif>
            {{ __('ui.admin.menu_security') }}
        </a>
    </div>
</details>

<p class="admin-group">{{ __('ui.admin.nav_data') }}</p>
<a href="{{ route('admin.import.create') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.import.*', 'admin.export')]) @if(request()->routeIs('admin.import.*', 'admin.export')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
    {{ __('ui.admin.menu_import') }}
</a>
<a href="{{ route('admin.export') }}" class="admin-link">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
    {{ __('ui.admin.menu_export') }}
</a>
<a href="{{ route('admin.duplicates.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.duplicates.*')]) @if(request()->routeIs('admin.duplicates.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
    {{ __('ui.admin.duplicates') }}
</a>
<a href="{{ route('admin.links.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.links.*')]) @if(request()->routeIs('admin.links.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
    {{ __('ui.admin.broken_links') }}
    @if($n('brokenLinks') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('brokenLinks')) }}</span>@endif
</a>
<a href="{{ route('admin.backups.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.backups.*')]) @if(request()->routeIs('admin.backups.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
    {{ __('ui.admin.backup') }}
</a>

<p class="admin-group">{{ __('ui.admin.nav_premium') }}</p>
<a href="{{ route('admin.premium-plans.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.premium-plans.*')]) @if(request()->routeIs('admin.premium-plans.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
    {{ __('ui.admin.menu_premium_plans') }}
</a>
<a href="{{ route('admin.premium-requests.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.premium-requests.*')]) @if(request()->routeIs('admin.premium-requests.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
    {{ __('ui.admin.menu_premium_requests') }}
    @if($n('premiumRequests') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('premiumRequests')) }}</span>@endif
</a>

<p class="admin-group">{{ __('ui.admin.nav_reports') }}</p>
<a href="{{ $dash }}#analytics" class="admin-link">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M7 16v-5"/><path d="M12 16V8"/><path d="M17 16v-8"/></svg>
    {{ __('ui.admin.stats') }}
</a>
<a href="{{ route('admin.activity.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.activity.*')]) @if(request()->routeIs('admin.activity.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
    {{ __('ui.admin.activity_log') }}
</a>
