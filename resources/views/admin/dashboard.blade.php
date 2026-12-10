@extends('layouts.admin')

@section('title', __('ui.admin.dashboard') . ' — ' . __('ui.site_name'))
@section('admin_heading', __('ui.admin.dashboard'))
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.dashboard') }}</h1>
        <p class="page-sub">{{ __('ui.admin.dashboard_sub') }}</p>
    </div>
    <p class="text-sm text-stone-500">{{ __('ui.admin.logged_in_as', ['name' => auth()->user()->name, 'email' => auth()->user()->email]) }}</p>
</div>

{{-- Stat cards — real database values only, each links to its page. --}}
<div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @include('admin.partials.stat-card', ['icon' => 'building', 'number' => \App\Support\Numbers::format($totalMadrasahs), 'label' => __('ui.admin.total_madrasahs'), 'href' => route('admin.madrasahs.index')])
    @include('admin.partials.stat-card', ['icon' => 'check', 'number' => \App\Support\Numbers::format($verifiedMadrasahs), 'label' => __('ui.admin.verified_madrasahs'), 'href' => route('admin.verification.index')])
    @include('admin.partials.stat-card', ['icon' => 'inbox', 'number' => \App\Support\Numbers::format($pendingApplications->count()), 'label' => __('ui.admin.pending_applications'), 'href' => '#applications'])
    @include('admin.partials.stat-card', ['icon' => 'briefcase', 'number' => \App\Support\Numbers::format($totalJobs), 'label' => __('ui.admin.total_jobs'), 'href' => route('admin.jobs.index')])
</div>

{{-- Quick actions — the five things an admin does most often. --}}
<section class="card mt-6 p-5">
    <h2 class="section-title">{{ __('ui.admin.quick_actions') }}</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <a href="{{ route('admin.import.create') }}" class="rounded-xl bg-stone-50 px-4 py-3.5 font-semibold text-emerald-900 ring-1 ring-line transition hover:bg-emerald-50 hover:ring-emerald-800/30">{{ __('ui.admin.add_madrasah') }}</a>
        <a href="{{ route('admin.verification.index') }}" class="rounded-xl bg-stone-50 px-4 py-3.5 font-semibold text-emerald-900 ring-1 ring-line transition hover:bg-emerald-50 hover:ring-emerald-800/30">{{ __('ui.admin.verify_madrasah') }}</a>
        <a href="#applications" class="rounded-xl bg-stone-50 px-4 py-3.5 font-semibold text-emerald-900 ring-1 ring-line transition hover:bg-emerald-50 hover:ring-emerald-800/30">{{ __('ui.admin.review_applications') }}</a>
        <a href="{{ route('admin.jobs.index') }}" class="rounded-xl bg-stone-50 px-4 py-3.5 font-semibold text-emerald-900 ring-1 ring-line transition hover:bg-emerald-50 hover:ring-emerald-800/30">{{ __('ui.admin.job_postings') }}</a>
        <a href="{{ route('admin.notices.create') }}" class="rounded-xl bg-stone-50 px-4 py-3.5 font-semibold text-emerald-900 ring-1 ring-line transition hover:bg-emerald-50 hover:ring-emerald-800/30">{{ __('ui.admin.publish_notice') }}</a>
    </div>
</section>

{{-- Pending tasks — everything waiting for a decision, in one place.
     Every row shows its real count (0 when there is nothing waiting). --}}
<section id="pending-actions" class="card mt-6 p-5">
    <h2 class="section-title">{{ __('ui.admin.pending_actions') }}</h2>
    <p class="page-sub">{{ __('ui.admin.pending_actions_intro') }}</p>
    <ul class="mt-3 divide-y divide-stone-100">
        @php
            $pendingRows = [
                ['label' => __('ui.admin.new_madrasah_applications'), 'count' => $pendingNewCount, 'href' => route('admin.madrasahs.pending')],
                ['label' => __('ui.admin.update_requests_pending'), 'count' => $pendingUpdateRequestsCount, 'href' => route('admin.update-requests.index')],
                ['label' => __('ui.admin.profile_claims'), 'count' => $pendingClaimsCount, 'href' => route('admin.madrasahs.claims')],
                ['label' => __('ui.admin.rep_approval'), 'count' => $pendingVerificationRequestsCount, 'href' => route('admin.verification.index')],
                ['label' => __('ui.admin.job_applications'), 'count' => $pendingApplications->count(), 'href' => '#applications'],
                ['label' => __('ui.admin.cover_requests'), 'count' => $pendingCoverRequestsCount, 'href' => route('admin.cover-requests.index')],
                ['label' => __('ui.premium.admin_requests'), 'count' => $pendingPremiumRequestsCount, 'href' => route('admin.premium-requests.index')],
                ['label' => __('ui.admin.pending_jobs'), 'count' => $pendingJobsCount, 'href' => '#jobs'],
                ['label' => __('ui.admin.notice_board'), 'count' => $draftNoticesCount, 'href' => '#notices'],
                ['label' => __('ui.admin.broken_links'), 'count' => $brokenLinksCount, 'href' => route('admin.links.index')],
            ];
        @endphp
        @foreach($pendingRows as $row)
            <li class="flex items-center justify-between gap-3 py-2.5">
                <span class="flex items-center gap-2.5">
                    <span class="h-2 w-2 shrink-0 rounded-full {{ $row['count'] > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}" aria-hidden="true"></span>
                    <span class="font-semibold text-emerald-950">{{ $row['label'] }}</span>
                </span>
                <span class="flex items-center gap-3">
                    <span class="text-lg font-semibold text-emerald-950">{{ \App\Support\Numbers::format($row['count']) }}</span>
                    <a href="{{ $row['href'] }}" class="link text-sm">{{ __('ui.admin.view') }}</a>
                </span>
            </li>
        @endforeach
    </ul>
</section>

{{-- Recent submissions — compact table with approve / reject actions. --}}
<section id="pending-submissions" class="card mt-6 scroll-mt-24 p-5">
    <h2 class="section-title">{{ __('ui.admin.recent_submissions') }} ({{ \App\Support\Numbers::count($pendingSubmissions->count()) }})</h2>
    @if($pendingSubmissions->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending_submissions')])
    @else
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-stone-500">
                        <th scope="col" class="py-2 pr-3 font-semibold">{{ __('ui.admin.col_name') }}</th>
                        <th scope="col" class="py-2 pr-3 font-semibold">{{ __('ui.admin.col_district') }}</th>
                        <th scope="col" class="py-2 pr-3 font-semibold whitespace-nowrap">{{ __('ui.admin.applied_date') }}</th>
                        <th scope="col" class="py-2 pr-3 font-semibold">{{ __('ui.common.status') }}</th>
                        <th scope="col" class="py-2 font-semibold">{{ __('ui.admin.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($pendingSubmissions as $s)
                        <tr>
                            <td class="py-3 pr-3 align-top">
                                <p class="font-semibold text-emerald-900">{{ $s->kindLabel() }} — {{ $s->name_bn ?? $s->name ?? ($s->madrasah?->displayName() ?? '') }}</p>
                                <p class="mt-0.5 text-xs text-stone-500">
                                    @if($s->kind === 'claim')
                                        {{ __('ui.admin.claimant') }}: {{ $s->claimant_name }} ({{ $s->relation }}) · {{ $s->claimant_phone ?? $s->claimant_email }}
                                    @else
                                        {{ $s->type ? __('ui.types.'.$s->type) : '' }}
                                        @if($s->phone) · {{ __('ui.common.phone') }}: {{ $s->phone }} @endif
                                        @if($s->description) · {{ \Illuminate\Support\Str::limit($s->description, 80) }} @endif
                                    @endif
                                </p>
                            </td>
                            <td class="py-3 pr-3 align-top whitespace-nowrap text-stone-600">{{ $s->district?->displayName() ?? $s->madrasah?->district?->displayName() ?? '—' }}</td>
                            <td class="py-3 pr-3 align-top whitespace-nowrap text-stone-600">{{ $s->created_at->format('d/m/Y') }}</td>
                            <td class="py-3 pr-3 align-top">@include('admin.partials.status-badge', ['status' => 'pending'])</td>
                            <td class="py-3 align-top whitespace-nowrap">
                                <span class="flex gap-2">
                                    <form action="{{ route('admin.submissions.approve', $s) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.approve') }}</button>
                                    </form>
                                    <form action="{{ route('admin.submissions.reject', $s) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-amber-800">{{ __('ui.admin.approval_note_new') }}</p>
    @endif
</section>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    {{-- Recent activity — latest 8 of the 10 the controller passes. --}}
    <section class="card p-5">
        <h2 class="section-title">{{ __('ui.admin.recent_activity') }}</h2>
        @if($recentActivity->isEmpty())
            @include('admin.partials.empty-state', ['text' => __('ui.admin.no_activity')])
        @else
            <ul class="timeline mt-4">
                @foreach($recentActivity->take(8) as $log)
                    <li class="timeline-item">
                        <p class="text-sm font-semibold text-emerald-950">{{ $log->description ?? (\Illuminate\Support\Facades\Lang::has('ui.activity.'.$log->action) ? __('ui.activity.'.$log->action) : $log->action) }}</p>
                        <p class="text-xs text-stone-400">{{ $log->user?->name ?? __('ui.common.system') }} · {{ $log->created_at->format('d/m/Y H:i') }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4"><a href="{{ route('admin.activity.index') }}" class="link text-sm">{{ __('ui.common.view_all_logs') }}</a></p>
        @endif
    </section>

    {{-- Directory statistics — compact CSS bars, no JS chart library. --}}
    <section id="analytics" class="card scroll-mt-24 p-5">
        <h2 class="section-title">{{ __('ui.admin.stats') }}</h2>
        <h3 class="mt-4 font-semibold text-emerald-950">{{ __('ui.admin.by_type') }}</h3>
        @php($maxType = $byType->max() ?: 1)
        <ul class="mt-2 space-y-2">
            @foreach($byType as $type => $count)
                <li class="bar-row">
                    <span class="bar-label">{{ __('ui.types.'.$type) }}</span>
                    <span class="bar-track"><span class="bar-fill block" style="width: {{ round($count / $maxType * 100) }}%"></span></span>
                    <span class="bar-value">{{ \App\Support\Numbers::count($count) }}</span>
                </li>
            @endforeach
        </ul>
        <h3 class="mt-5 font-semibold text-emerald-950">{{ __('ui.admin.by_division') }}</h3>
        @php($maxDivision = $byDivision->max('madrasahs_count') ?: 1)
        <ul class="mt-2 space-y-2">
            @foreach($byDivision as $division)
                <li class="bar-row">
                    <span class="bar-label">{{ $division->displayName() }}</span>
                    <span class="bar-track"><span class="bar-fill block" style="width: {{ round($division->madrasahs_count / $maxDivision * 100) }}%"></span></span>
                    <span class="bar-value">{{ \App\Support\Numbers::count($division->madrasahs_count) }}</span>
                </li>
            @endforeach
        </ul>
        <h3 class="mt-5 font-semibold text-emerald-950">{{ __('ui.admin.by_district') }}</h3>
        @php($maxDistrict = $byDistrict->max('madrasahs_count') ?: 1)
        <ul class="mt-2 space-y-2">
            @foreach($byDistrict as $district)
                <li class="bar-row">
                    <span class="bar-label">{{ $district->displayName() }}</span>
                    <span class="bar-track"><span class="bar-fill block" style="width: {{ round($district->madrasahs_count / $maxDistrict * 100) }}%"></span></span>
                    <span class="bar-value">{{ \App\Support\Numbers::count($district->madrasahs_count) }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-2 text-right"><a href="{{ route('admin.madrasahs.index') }}" class="link text-sm">{{ __('ui.admin.view_details') }}</a></p>
        <h3 class="mt-5 font-semibold text-emerald-950">{{ __('ui.admin.monthly_trend') }}</h3>
        @php($maxMonth = $monthlyTrend->max('total') ?: 1)
        <ul class="mt-2 space-y-2">
            @foreach($monthlyTrend as $month)
                <li class="bar-row">
                    <span class="bar-label">{{ $month['label'] }}</span>
                    <span class="bar-track"><span class="bar-fill block" style="width: {{ round($month['total'] / $maxMonth * 100) }}%"></span></span>
                    <span class="bar-value">{{ \App\Support\Numbers::count($month['total']) }}</span>
                </li>
            @endforeach
        </ul>
    </section>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    {{-- The action queues — unchanged functionality, kept reachable. --}}
    <div class="space-y-6 lg:col-span-2">
        <section id="reviews" class="card scroll-mt-24 p-5">
            <h2 class="section-title">{{ __('ui.admin.pending_reviews_heading') }} ({{ \App\Support\Numbers::count($pendingReviews->count()) }})</h2>
            <p class="page-sub">{{ __('ui.admin.review_approval_note') }}</p>
            @if($pendingReviews->isEmpty())
                @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending_reviews')])
            @else
                <ul class="mt-3 space-y-3">
                    @foreach($pendingReviews as $review)
                        <li class="rounded-xl bg-stone-50 px-4 py-3 ring-1 ring-line">
                            <p class="font-semibold text-emerald-900">{{ $review->name }} — {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                            <p class="mt-1 text-sm text-stone-600">{{ $review->comment }}</p>
                            <p class="mt-1 text-xs text-stone-400">{{ $review->madrasah->displayName() }} · {{ $review->created_at->format('d/m/Y H:i') }}</p>
                            <div class="mt-2 flex gap-2">
                                <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.publish') }}</button>
                                </form>
                                <form action="{{ route('admin.reviews.reject', $review) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section id="jobs" class="card scroll-mt-24 p-5">
            <h2 class="section-title">{{ __('ui.admin.pending_jobs') }}</h2>
            @if($pendingJobs->isEmpty())
                @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending_jobs')])
            @else
                <ul class="mt-3 space-y-2">
                    @foreach($pendingJobs as $job)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-stone-50 px-4 py-2.5 ring-1 ring-line">
                            <span>{{ $job->title }} — {{ $job->madrasah->displayName() }}</span>
                            <span class="flex gap-2">
                                <form action="{{ route('admin.jobs.approve', $job) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.publish') }}</button>
                                </form>
                                <form action="{{ route('admin.jobs.reject', $job) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                </form>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section id="applications" class="card scroll-mt-24 p-5">
            <h2 class="section-title">{{ __('ui.admin.applications_pending') }}</h2>
            @if($pendingApplications->isEmpty())
                @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending_applications')])
            @else
                <ul class="mt-3 space-y-2">
                    @foreach($pendingApplications as $app)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-stone-50 px-4 py-2.5 ring-1 ring-line">
                            <span>{{ $app->name }} ({{ $app->phone }}) — {{ $app->job->title }} · {{ $app->job->madrasah->displayName() }}@if($app->message) — “{{ $app->message }}”@endif</span>
                            <form action="{{ route('admin.applications.reviewed', $app) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.reviewed') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section id="notices" class="card scroll-mt-24 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="section-title">{{ __('ui.admin.notice_board') }}</h2>
                <a href="{{ route('admin.notices.create') }}" class="btn-primary btn-sm">{{ __('ui.admin.new_notice') }}</a>
            </div>
            @if($notices->isEmpty())
                @include('admin.partials.empty-state', ['text' => __('ui.admin.no_notices')])
            @else
                <ul class="mt-3 space-y-2">
                    @foreach($notices as $notice)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-stone-50 px-4 py-2.5 ring-1 ring-line">
                            <span>
                                <span class="font-semibold">{{ $notice->title }}</span>
                                <span class="text-sm text-stone-500">— {{ __('ui.status.'.$notice->status) }}{{ $notice->madrasah ? ' · ' . $notice->madrasah->displayName() : '' }}</span>
                            </span>
                            @if($notice->status !== 'published')
                                <span class="flex gap-2">
                                    <form action="{{ route('admin.notices.publish', $notice) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.publish') }}</button>
                                    </form>
                                    @if($notice->status === 'draft')
                                        <form action="{{ route('admin.notices.reject', $notice) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                        </form>
                                    @endif
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.unverified_madrasahs') }} ({{ \App\Support\Numbers::count($unverifiedMadrasahs->count()) }})</h2>
            @if($unverifiedMadrasahs->isEmpty())
                @include('admin.partials.empty-state', ['text' => __('ui.admin.all_verified')])
            @else
                <ul class="mt-3 space-y-2">
                    @foreach($unverifiedMadrasahs as $m)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-stone-50 px-4 py-2.5 ring-1 ring-line">
                            <span>{{ $m->displayName() }} — {{ $m->typeLabel() }}</span>
                            <form action="{{ route('admin.madrasahs.verify', $m) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.verify') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="space-y-6">
        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.flagged') }} ({{ \App\Support\Numbers::count($flaggedMadrasahs->count()) }})</h2>
            @if($flaggedMadrasahs->isEmpty())
                @include('admin.partials.empty-state', ['text' => __('ui.admin.no_flags')])
            @else
                {{-- Scrollable: shows ~4 items at a time, the rest by
                     scrolling — the list is long (14 items) and used
                     to push the whole dashboard down. The count in
                     the heading stays visible above the scroll area. --}}
                <div class="mt-3 max-h-96 overflow-y-auto pr-1">
                    <ul class="space-y-2">
                        @foreach($flaggedMadrasahs as $m)
                            <li class="rounded-lg bg-amber-50 px-4 py-3 ring-1 ring-amber-100">
                                <a href="{{ route('madrasahs.show', $m->slug) }}" class="font-semibold text-emerald-900 underline">{{ $m->displayName() }}</a>
                                <p class="mt-1 text-sm text-amber-900">{{ $m->data_notes }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
