{{--
    Admin sidebar navigation. Only links to features that actually exist —
    every item below is a real route (see routes/web.php). Counts come from
    the AdminSidebarComposer (AppServiceProvider) and are live database
    values, never hardcoded.
--}}
@php
    $counts = $adminNavCounts ?? [];
    $n = fn ($key) => (int) ($counts[$key] ?? 0);
    $dash = route('admin.dashboard');
@endphp

<p class="admin-group">{{ __('ui.admin.nav_dashboard') }}</p>
<a href="{{ route('admin.dashboard') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
    {{ __('ui.admin.menu_overview') }}
</a>

<p class="admin-group">{{ __('ui.admin.nav_madrasahs') }}</p>
<a href="{{ route('admin.madrasahs.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.madrasahs.index')]) @if(request()->routeIs('admin.madrasahs.index')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
    {{ __('ui.admin.menu_all_madrasahs') }}
</a>
<a href="{{ route('admin.verification.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.verification.index', 'admin.madrasahs.show')]) @if(request()->routeIs('admin.verification.index', 'admin.madrasahs.show')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
    {{ __('ui.admin.verification_center') }}
    @if($n('unverified') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('unverified')) }}</span>@endif
</a>
<a href="{{ $dash }}#pending-submissions" class="admin-link">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
    {{ __('ui.admin.pending_submissions') }}
    @if($n('submissions') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('submissions')) }}</span>@endif
</a>
<a href="{{ route('admin.update-requests.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.update-requests.*')]) @if(request()->routeIs('admin.update-requests.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
    {{ __('ui.admin.update_requests') }}
    @if($n('updateRequests') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('updateRequests')) }}</span>@endif
</a>
<a href="{{ route('admin.cover-requests.index') }}" @class(['admin-link', 'admin-link-active' => request()->routeIs('admin.cover-requests.*')]) @if(request()->routeIs('admin.cover-requests.*')) aria-current="page" @endif>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
    {{ __('ui.admin.cover_requests') }}
    @if($n('coverRequests') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('coverRequests')) }}</span>@endif
</a>

<p class="admin-group">{{ __('ui.admin.nav_content') }}</p>
<a href="{{ $dash }}#notices" class="admin-link">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
    {{ __('ui.admin.menu_notices') }}
    @if($n('draftNotices') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('draftNotices')) }}</span>@endif
</a>
<a href="{{ $dash }}#jobs" class="admin-link">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2Z"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
    {{ __('ui.admin.menu_jobs') }}
    @if($n('pendingJobs') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('pendingJobs')) }}</span>@endif
</a>
<a href="{{ $dash }}#applications" class="admin-link">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/></svg>
    {{ __('ui.admin.menu_applications') }}
    @if($n('pendingApplications') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('pendingApplications')) }}</span>@endif
</a>
<a href="{{ $dash }}#reviews" class="admin-link">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
    {{ __('ui.admin.menu_reviews') }}
    @if($n('pendingReviews') > 0)<span class="admin-link-count">{{ \App\Support\Numbers::format($n('pendingReviews')) }}</span>@endif
</a>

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
