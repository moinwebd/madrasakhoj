{{--
    Representative dashboard OVERVIEW (/protinidhi) — summary only.
    The old page held every feature at once; the edit form, logo /
    cover uploads, notices and jobs now live on their own pages
    (see the sidebar). This page shows the welcome + status, four
    compact stat cards, the profile status, recent activity and
    important notifications — all from real database data.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.dashboard') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.dashboard'))
@section('rep_subtitle', __('ui.rep.overview_sub'))

@section('rep_content')
@if($madrasahs->count() > 1)
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach($madrasahs as $m)
            <a href="{{ route('rep.dashboard', ['madrasah' => $m->id]) }}" class="{{ $madrasah && $m->id === $madrasah->id ? 'btn-primary btn-sm' : 'btn-outline btn-sm' }}">{{ $m->displayName() }}</a>
        @endforeach
    </div>
@endif

@if(! $madrasah)
    <p class="card p-4 text-sm text-stone-500">{{ __('ui.rep.no_madrasah') }}</p>
@else
    {{-- Welcome + approval status --}}
    <section class="card p-4">
        <h2 class="text-lg font-semibold text-emerald-950">{{ __('ui.rep.welcome', ['name' => auth()->user()->name]) }}</h2>
        <p class="mt-1 text-sm text-stone-600">
            {{ $madrasah->displayName() }} · {{ $madrasah->typeLabel() }}
            @if($madrasah->district) · {{ $madrasah->district->displayName() }} @endif
        </p>
        <p class="mt-2">
            @if($madrasah->verified)
                <span class="badge-verified">{{ __('ui.common.verified') }}</span>
            @else
                <span class="badge-pending">{{ __('ui.rep.approval_status') }}: {{ __('ui.common.not_verified') }}</span>
            @endif
        </p>
    </section>

    {{-- Compact summary cards (real data only) --}}
    <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card p-4">
            <dt class="text-sm font-bold text-stone-500">{{ __('ui.rep.views') }}</dt>
            <dd class="mt-1 text-2xl font-semibold text-emerald-950">{{ \App\Support\Numbers::format($madrasah->views_count) }}</dd>
        </div>
        <div class="card p-4">
            <dt class="text-sm font-bold text-stone-500">{{ __('ui.rep.phone_clicks') }}</dt>
            <dd class="mt-1 text-2xl font-semibold text-emerald-950">{{ \App\Support\Numbers::format($clicks['phone']) }}</dd>
        </div>
        <div class="card p-4">
            <dt class="text-sm font-bold text-stone-500">{{ __('ui.rep.website_clicks') }}</dt>
            <dd class="mt-1 text-2xl font-semibold text-emerald-950">{{ \App\Support\Numbers::format($clicks['website']) }}</dd>
        </div>
        <div class="card p-4">
            <dt class="text-sm font-bold text-stone-500">{{ __('ui.rep.completion_label') }}</dt>
            <dd class="mt-1 text-2xl font-semibold text-emerald-950">{{ \App\Support\Numbers::format($completion['percent']) }}%</dd>
        </div>
    </dl>
    <p class="mt-2 text-xs text-stone-500">{{ __('ui.rep.stats_note') }}</p>

    {{-- Madrasah profile status --}}
    <section class="mt-4 card p-4">
        <h2 class="section-title">{{ __('ui.rep.profile_status') }}</h2>
        <p class="mt-2 text-sm font-bold text-stone-700">{{ __('ui.rep.completion', ['percent' => \App\Support\Numbers::format($completion['percent'])]) }}</p>
        <div class="mt-1 h-3 w-full overflow-hidden rounded-full bg-stone-100">
            <div class="h-3 rounded-full bg-emerald-700" style="width: {{ $completion['percent'] }}%"></div>
        </div>
        @if($completion['missing'])
            <p class="mt-2 text-sm text-stone-600">{{ __('ui.rep.missing', ['items' => implode(', ', $completion['missing'])]) }}</p>
        @else
            <p class="mt-2 text-sm font-semibold text-emerald-800">{{ __('ui.rep.complete') }}</p>
        @endif
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="btn-outline btn-sm">{{ __('ui.rep.view_profile') }}</a>
            <a href="{{ route('rep.update-requests.create', $madrasah) }}" class="btn-primary btn-sm">{{ __('ui.rep.edit_profile') }}</a>
            @if(! $madrasah->verified && ! $pendingVerification)
                <form action="{{ route('rep.verification-requests.store', $madrasah) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn-outline btn-sm">{{ __('ui.rep.request_verification') }}</button>
                </form>
            @endif
        </div>
        @if($pendingVerification)
            <p class="mt-2 text-sm text-amber-800">{{ __('ui.rep.verification_pending', ['date' => $pendingVerification->created_at->format('d/m/Y')]) }}</p>
        @endif
        @if($pendingUpdateRequests->isNotEmpty())
            <p class="mt-2 text-sm text-amber-800">{{ __('ui.rep.pending_requests') }}: {{ \App\Support\Numbers::count($pendingUpdateRequests->count()) }}</p>
        @endif
    </section>

    {{-- Recent activity --}}
    <section class="mt-4 card p-4">
        <h2 class="section-title">{{ __('ui.rep.recent_activity') }}</h2>
        @if($recentActivity->isEmpty())
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_activity') }}</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach($recentActivity as $item)
                    <li class="rounded-xl bg-stone-50 px-4 py-2 text-sm ring-1 ring-line">
                        <a href="{{ $item['url'] }}" class="font-semibold text-emerald-900 hover:underline">{{ $item['title'] }}</a>
                        @if($item['detail'] !== '')<span class="text-stone-600"> — {{ $item['detail'] }}</span>@endif
                        <span class="ml-1 inline-flex items-center gap-1 whitespace-nowrap">
                            @if($item['status'] === 'approved' || $item['status'] === 'published')
                                <span class="badge-approved">{{ __('ui.status.'.$item['status']) }}</span>
                            @elseif($item['status'] === 'rejected')
                                <span class="badge-rejected">{{ __('ui.status.'.$item['status']) }}</span>
                            @else
                                <span class="badge-pending">{{ __('ui.status.'.$item['status']) }}</span>
                            @endif
                        </span>
                        <span class="block text-xs text-stone-500">{{ $item['date']->format('d/m/Y H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Important notifications --}}
    <section class="mt-4 card p-4">
        <h2 class="section-title">{{ __('ui.rep.important_notifications') }}</h2>
        @if($notifications->isEmpty())
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_notifications') }}</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach($notifications as $notification)
                    <li class="rounded-xl bg-stone-50 px-4 py-2 text-sm ring-1 ring-line">
                        <a href="{{ route('notifications.show', $notification) }}" class="font-semibold text-emerald-900 hover:underline">{{ $notification->data['title'] ?? '' }}</a>
                        @if(! $notification->read_at)
                            <span class="badge-pending">{{ __('ui.notifications.unread') }}</span>
                        @endif
                        <span class="block text-xs text-stone-500">{{ $notification->created_at->format('d/m/Y H:i') }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3"><a href="{{ route('notifications.index') }}" class="link text-sm">{{ __('ui.rep.view_all_notifications') }}</a></p>
        @endif
    </section>

    {{-- Premium listings (advertising) — kept compact on the overview --}}
    <section class="mt-4 card p-4">
        <h2 class="section-title">{{ __('ui.premium.heading') }}</h2>
        @if($activePremiums->isNotEmpty())
            <ul class="mt-2 space-y-1 text-sm">
                @foreach($activePremiums as $premiumRequest)
                    <li><span class="inline-block rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-amber-950">{{ __('ui.premium.badge') }}</span> {{ $premiumRequest->plan->name }} · {{ __('ui.premium.expires') }}: {{ $premiumRequest->expires_at->format('d/m/Y') }}</li>
                @endforeach
            </ul>
        @else
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.premium.no_active_premium') }}</p>
        @endif
        @if($pendingPremiumRequests->isNotEmpty())
            <p class="mt-2 text-sm text-amber-800">{{ __('ui.premium.pending_requests') }}: {{ \App\Support\Numbers::format($pendingPremiumRequests->count()) }}</p>
        @endif
        <p class="mt-3"><a href="{{ route('rep.premium-requests.create', $madrasah) }}" class="btn-gold btn-sm">{{ __('ui.premium.request_btn') }}</a> <a href="{{ route('rep.premium-requests.index', $madrasah) }}" class="ml-2 text-sm text-stone-600 underline">{{ __('ui.rep.view_premium_requests') }}</a></p>
    </section>
@endif
@endsection
