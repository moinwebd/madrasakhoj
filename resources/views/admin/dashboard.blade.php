@extends('layouts.app')

@section('title', __('ui.admin.dashboard') . ' — ' . __('ui.site_name'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.dashboard') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.logged_in_as', ['name' => auth()->user()->name, 'email' => auth()->user()->email]) }}</p>

<div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-5">
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ \App\Support\Numbers::format($totalMadrasahs) }}</p><p class="text-sm text-stone-500">{{ __('ui.admin.total_madrasahs') }}</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ \App\Support\Numbers::format($verifiedMadrasahs) }}</p><p class="text-sm text-stone-500">{{ __('ui.admin.verified') }}</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ \App\Support\Numbers::format($pendingSubmissions->count()) }}</p><p class="text-sm text-stone-500">{{ __('ui.admin.pending_submissions') }}</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ \App\Support\Numbers::format($pendingApplications->count()) }}</p><p class="text-sm text-stone-500">{{ __('ui.admin.pending_applications') }}</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ \App\Support\Numbers::format($pendingReviews->count()) }}</p><p class="text-sm text-stone-500">{{ __('ui.admin.pending_reviews') }}</p></div>
</div>

<nav class="mt-6 flex flex-wrap gap-2 text-sm font-semibold">
    <a href="{{ route('admin.verification.index') }}" class="rounded-lg bg-emerald-700 px-3 py-1 text-white">{{ __('ui.admin.verification_center') }}</a>
    <a href="{{ route('admin.duplicates.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.admin.duplicates') }}</a>
    <a href="{{ route('admin.import.create') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.admin.csv_import_export') }}</a>
    <a href="{{ route('admin.activity.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.admin.activity_log') }}</a>
    <a href="{{ route('admin.links.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.admin.broken_links') }} @if($brokenLinksCount > 0) ({{ \App\Support\Numbers::format($brokenLinksCount) }}) @endif</a>
    <a href="{{ route('admin.backups.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.admin.backup') }}</a>
    <a href="{{ route('admin.update-requests.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.admin.update_requests') }} @if($pendingUpdateRequestsCount > 0) ({{ \App\Support\Numbers::format($pendingUpdateRequestsCount) }}) @endif</a>
    <a href="{{ route('admin.cover-requests.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.admin.cover_requests') }} @if($pendingCoverRequestsCount > 0) ({{ \App\Support\Numbers::format($pendingCoverRequestsCount) }}) @endif</a>
    <a href="{{ route('admin.premium-requests.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.premium.admin_requests') }} @if($pendingPremiumRequestsCount > 0) ({{ \App\Support\Numbers::format($pendingPremiumRequestsCount) }}) @endif</a>
    <a href="{{ route('admin.premium-plans.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">{{ __('ui.premium.admin_plans') }}</a>
</nav>

{{-- Phase 2 portal: pending representative work at a glance. --}}
<p class="mt-4 text-sm text-stone-600">{{ __('ui.admin.rep_portal_summary', ['u' => \App\Support\Numbers::format($pendingUpdateRequestsCount), 'c' => \App\Support\Numbers::format($pendingCoverRequestsCount), 'v' => \App\Support\Numbers::format($pendingVerificationRequestsCount), 'd' => \App\Support\Numbers::format($draftNoticesCount)]) }}</p>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.stats') }}</h2>
    <div class="mt-2 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
            <h3 class="font-bold text-emerald-950">{{ __('ui.admin.by_type') }}</h3>
            <ul class="mt-2 space-y-1 text-sm text-stone-700">
                @foreach($byType as $type => $count)
                    <li class="flex justify-between"><span>{{ __('ui.types.'.$type) }}</span><span class="font-bold">{{ \App\Support\Numbers::count($count) }}</span></li>
                @endforeach
            </ul>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
            <h3 class="font-bold text-emerald-950">{{ __('ui.admin.by_division') }}</h3>
            <ul class="mt-2 space-y-1 text-sm text-stone-700">
                @foreach($byDivision as $division)
                    <li class="flex justify-between"><span>{{ $division->displayName() }}</span><span class="font-bold">{{ \App\Support\Numbers::count($division->madrasahs_count) }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>
    <p class="mt-2 text-sm text-stone-600">{{ __('ui.admin.pending_summary', ['new' => \App\Support\Numbers::format($pendingNewCount), 'claims' => \App\Support\Numbers::format($pendingClaimsCount), 'jobs' => \App\Support\Numbers::format($pendingJobsCount), 'links' => \App\Support\Numbers::format($brokenLinksCount)]) }}</p>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.recent_activity') }}</h2>
    @if($recentActivity->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_activity') }}</p>
    @else
        <ul class="mt-2 space-y-1 text-sm text-stone-600">
            @foreach($recentActivity as $log)
                <li class="rounded-lg bg-white px-3 py-2 ring-1 ring-stone-100">{{ $log->description ?? (\Illuminate\Support\Facades\Lang::has('ui.activity.'.$log->action) ? __('ui.activity.'.$log->action) : $log->action) }} — <span class="text-xs text-stone-400">{{ $log->user?->name ?? __('ui.common.system') }} · {{ $log->created_at->format('d/m/Y H:i') }}</span></li>
            @endforeach
        </ul>
        <p class="mt-2"><a href="{{ route('admin.activity.index') }}" class="text-sm font-semibold text-emerald-800 underline">{{ __('ui.common.view_all_logs') }}</a></p>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.pending_submissions_claims') }} ({{ \App\Support\Numbers::count($pendingSubmissions->count()) }})</h2>
    @if($pendingSubmissions->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_pending_submissions') }}</p>
    @else
        <ul class="mt-2 space-y-3">
            @foreach($pendingSubmissions as $s)
                <li class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold text-emerald-900">{{ $s->kindLabel() }} — {{ $s->name_bn ?? $s->name ?? ($s->madrasah?->displayName() ?? '') }}</p>
                    <p class="mt-1 text-sm text-stone-600">
                        @if($s->kind === 'claim')
                            {{ __('ui.admin.claimant') }}: {{ $s->claimant_name }} ({{ $s->relation }}) · {{ $s->claimant_phone ?? $s->claimant_email }} · {{ $s->message }}
                        @else
                            {{ $s->type ? __('ui.types.'.$s->type) : '' }}
                            @if($s->district) · {{ $s->district->displayName() }} @endif
                            @if($s->phone) · {{ __('ui.common.phone') }}: {{ $s->phone }} @endif
                            @if($s->description) · {{ $s->description }} @endif
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-stone-400">{{ $s->created_at->format('d/m/Y H:i') }}</p>
                    <div class="mt-2 flex gap-2">
                        <form action="{{ route('admin.submissions.approve', $s) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.approve') }}</button>
                        </form>
                        <form action="{{ route('admin.submissions.reject', $s) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reject') }}</button>
                        </form>
                    </div>
                    <p class="mt-1 text-xs text-amber-800">{{ __('ui.admin.approval_note_new') }}</p>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.pending_reviews_heading') }} ({{ \App\Support\Numbers::count($pendingReviews->count()) }})</h2>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.review_approval_note') }}</p>
    @if($pendingReviews->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_pending_reviews') }}</p>
    @else
        <ul class="mt-2 space-y-3">
            @foreach($pendingReviews as $review)
                <li class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold text-emerald-900">{{ $review->name }} — {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                    <p class="mt-1 text-sm text-stone-600">{{ $review->comment }}</p>
                    <p class="mt-1 text-xs text-stone-400">{{ $review->madrasah->displayName() }} · {{ $review->created_at->format('d/m/Y H:i') }}</p>
                    <div class="mt-2 flex gap-2">
                        <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.publish') }}</button>
                        </form>
                        <form action="{{ route('admin.reviews.reject', $review) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reject') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.unverified_madrasahs') }} ({{ \App\Support\Numbers::count($unverifiedMadrasahs->count()) }})</h2>
    @if($unverifiedMadrasahs->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.all_verified') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($unverifiedMadrasahs as $m)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>{{ $m->displayName() }} — {{ $m->typeLabel() }}</span>
                    <form action="{{ route('admin.madrasahs.verify', $m) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.verify') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.pending_jobs') }}</h2>
    @if($pendingJobs->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_pending_jobs') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($pendingJobs as $job)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>{{ $job->title }} — {{ $job->madrasah->displayName() }}</span>
                    <span class="flex gap-2">
                        <form action="{{ route('admin.jobs.approve', $job) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.publish') }}</button>
                        </form>
                        <form action="{{ route('admin.jobs.reject', $job) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reject') }}</button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.applications_pending') }}</h2>
    @if($pendingApplications->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_pending_applications') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($pendingApplications as $app)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>{{ $app->name }} ({{ $app->phone }}) — {{ $app->job->title }} · {{ $app->job->madrasah->displayName() }}@if($app->message) — “{{ $app->message }}”@endif</span>
                    <form action="{{ route('admin.applications.reviewed', $app) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reviewed') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.notice_board') }}</h2>
    <p class="mt-2"><a href="{{ route('admin.notices.create') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.admin.new_notice') }}</a></p>
    @if($notices->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_notices') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($notices as $notice)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <span class="font-semibold">{{ $notice->title }}</span>
                        <span class="text-sm text-stone-500">— {{ __('ui.status.'.$notice->status) }}{{ $notice->madrasah ? ' · ' . $notice->madrasah->displayName() : '' }}</span>
                    </span>
                    @if($notice->status !== 'published')
                        <span class="flex gap-2">
                            <form action="{{ route('admin.notices.publish', $notice) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.publish') }}</button>
                            </form>
                            @if($notice->status === 'draft')
                                <form action="{{ route('admin.notices.reject', $notice) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reject') }}</button>
                                </form>
                            @endif
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.flagged') }} ({{ \App\Support\Numbers::count($flaggedMadrasahs->count()) }})</h2>
    @if($flaggedMadrasahs->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_flags') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($flaggedMadrasahs as $m)
                <li class="rounded-lg bg-amber-50 px-4 py-3 ring-1 ring-amber-100">
                    <a href="{{ route('madrasahs.show', $m->slug) }}" class="font-semibold text-emerald-900 underline">{{ $m->displayName() }}</a>
                    <p class="mt-1 text-sm text-amber-900">{{ $m->data_notes }}</p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
