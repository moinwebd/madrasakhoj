@extends('layouts.app')

@section('title', __('ui.rep.dashboard') . ' — ' . __('ui.site_name'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.rep.dashboard') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.rep.intro') }}</p>

@if($madrasahs->count() > 1)
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach($madrasahs as $m)
            <a href="{{ route('rep.dashboard', ['madrasah' => $m->id]) }}" class="{{ $madrasah && $m->id === $madrasah->id ? 'btn-primary btn-sm' : 'btn-outline btn-sm' }}">{{ $m->displayName() }}</a>
        @endforeach
    </div>
@endif

@if(! $madrasah)
    <p class="card mt-6 p-4 text-sm text-stone-500">{{ __('ui.rep.no_madrasah') }}</p>
@else
    <section class="mt-6 card p-4">
        <h2 class="section-title">{{ $madrasah->displayName() }}</h2>
        <p class="mt-1 text-sm text-stone-500">
            {{ $madrasah->typeLabel() }}
            @if($madrasah->district) · {{ $madrasah->district->displayName() }} @endif
            · {{ $madrasah->verified ? __('ui.common.verified') : __('ui.common.not_verified') }}
            · <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="link">{{ __('ui.rep.public_profile') }}</a>
        </p>

        {{-- Profile completion --}}
        <div class="mt-4">
            <p class="field-label">{{ __('ui.rep.completion', ['percent' => \App\Support\Numbers::format($completion['percent'])]) }}</p>
            <div class="mt-1 h-3 w-full overflow-hidden rounded-full bg-stone-100">
                <div class="h-3 rounded-full bg-emerald-700" style="width: {{ $completion['percent'] }}%"></div>
            </div>
            @if($completion['missing'])
                <p class="mt-2 text-sm text-stone-600">{{ __('ui.rep.missing', ['items' => implode(', ', $completion['missing'])]) }}</p>
            @else
                <p class="mt-2 text-sm font-semibold text-emerald-800">{{ __('ui.rep.complete') }}</p>
            @endif
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('rep.update-requests.create', $madrasah) }}" class="btn-primary btn-sm">{{ __('ui.rep.request_update') }}</a>
            <a href="{{ route('rep.jobs.create', $madrasah) }}" class="btn-outline btn-sm">{{ __('ui.rep.new_job') }}</a>
            <a href="{{ route('rep.notices.create', $madrasah) }}" class="btn-outline btn-sm">{{ __('ui.rep.new_notice') }}</a>
            <a href="{{ route('rep.premium-requests.create', $madrasah) }}" class="btn-gold btn-sm">{{ __('ui.premium.request_btn') }}</a>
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
    </section>

    {{-- Premium listings (advertising) --}}
    <section class="mt-6 card p-4">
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
        <p class="mt-3"><a href="{{ route('rep.premium-requests.create', $madrasah) }}" class="btn-gold btn-sm">{{ __('ui.premium.request_btn') }}</a></p>
    </section>

    {{-- Analytics --}}
    <section class="mt-6 card p-4">
        <h2 class="section-title">{{ __('ui.rep.stats') }}</h2>
        <dl class="mt-2 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-line"><dt class="font-bold text-stone-500">{{ __('ui.rep.views') }}</dt><dd class="mt-1 text-xl font-bold">{{ \App\Support\Numbers::format($madrasah->views_count) }}</dd></div>
            <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-line"><dt class="font-bold text-stone-500">{{ __('ui.rep.phone_clicks') }}</dt><dd class="mt-1 text-xl font-bold">{{ \App\Support\Numbers::format($clicks['phone']) }}</dd></div>
            <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-line"><dt class="font-bold text-stone-500">{{ __('ui.rep.email_clicks') }}</dt><dd class="mt-1 text-xl font-bold">{{ \App\Support\Numbers::format($clicks['email']) }}</dd></div>
            <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-line"><dt class="font-bold text-stone-500">{{ __('ui.rep.website_clicks') }}</dt><dd class="mt-1 text-xl font-bold">{{ \App\Support\Numbers::format($clicks['website']) }}</dd></div>
        </dl>
        <p class="mt-2 text-xs text-stone-500">{{ __('ui.rep.stats_note') }}</p>
    </section>

    {{-- Cover image request --}}
    <section class="mt-6 card p-4">
        <h2 class="section-title">{{ __('ui.rep.cover_heading') }}</h2>
        @if($madrasah->coverImageUrl())
            <img src="{{ $madrasah->coverImageUrl() }}" alt="{{ __('ui.rep.cover_alt') }}" width="{{ $madrasah->cover_image_width ?? 1200 }}" height="{{ $madrasah->cover_image_height ?? 800 }}" class="mt-3 max-h-48 rounded-lg object-cover" decoding="async">
        @else
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_cover') }}</p>
        @endif
        @if($pendingCoverRequests->isNotEmpty())
            <p class="mt-2 text-sm text-amber-800">{{ __('ui.rep.cover_pending', ['date' => $pendingCoverRequests->first()->created_at->format('d/m/Y')]) }}</p>
            <form action="{{ route('rep.cover-requests.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm">{{ __('ui.rep.cancel_request') }}</button>
            </form>
        @endif
        <form action="{{ route('rep.cover-requests.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" required class="text-sm">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.rep.cover_request_btn') }}</button>
        </form>
        <p class="field-hint">{{ __('ui.rep.cover_hint') }}</p>
        @error('cover')<p class="field-error">{{ $message }}</p>@enderror
    </section>

    {{-- Logo request --}}
    <section class="mt-6 card p-4">
        <h2 class="section-title">{{ __('ui.rep.logo_heading') }}</h2>
        @if($madrasah->logoImageUrl())
            <div class="mt-3 flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 ring-1 ring-line">
                <img src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.rep.logo_alt') }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain" decoding="async">
            </div>
        @else
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_logo') }}</p>
        @endif
        @if($pendingLogoRequests->isNotEmpty())
            <p class="mt-2 text-sm text-amber-800">{{ __('ui.rep.logo_pending', ['date' => $pendingLogoRequests->first()->created_at->format('d/m/Y')]) }}</p>
            <form action="{{ route('rep.logo-requests.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm">{{ __('ui.rep.cancel_request') }}</button>
            </form>
        @endif
        <form action="{{ route('rep.logo-requests.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required class="text-sm">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.rep.logo_request_btn') }}</button>
        </form>
        <p class="field-hint">{{ __('ui.rep.logo_hint') }}</p>
        @error('logo')<p class="field-error">{{ $message }}</p>@enderror
    </section>

    {{-- Pending update requests --}}
    <section class="mt-6 card p-4">
        <h2 class="section-title">{{ __('ui.rep.pending_requests') }} ({{ \App\Support\Numbers::count($pendingUpdateRequests->count()) }})</h2>
        @if($pendingUpdateRequests->isEmpty())
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_pending_requests') }}</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach($pendingUpdateRequests as $r)
                    <li class="rounded-xl bg-stone-50 px-4 py-2 text-sm ring-1 ring-line">
                        {{ $r->user?->name ?? '' }} · {{ $r->created_at->format('d/m/Y H:i') }} —
                        {{ collect(array_keys($r->changes ?? []))->map(fn ($f) => \App\Support\UpdateRequestFields::label($f))->implode(', ') }}
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Jobs posted by this madrasah --}}
    <section class="mt-6 card p-4">
        <h2 class="section-title">{{ __('ui.rep.jobs_heading') }}</h2>
        @if($jobs->isEmpty())
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_jobs') }}</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach($jobs as $job)
                    <li class="rounded-xl bg-stone-50 px-4 py-2 text-sm ring-1 ring-line">
                        <span class="font-semibold">{{ $job->title }}</span>
                        <span class="text-stone-500">— {{ __('ui.status.'.$job->status) }}</span>
                        @if($job->deadline)
                            <span class="text-stone-500">· {{ __('ui.jobs.deadline') }}: {{ $job->deadline->format('d/m/Y') }}</span>
                        @endif
                        @if($job->status === 'approved')
                            <a href="{{ route('jobs.show', $job->id) }}" class="link">· {{ __('ui.rep.view_job') }}</a>
                        @endif
                        <span class="ml-2 inline-flex items-center gap-2">
                            <a href="{{ route('rep.jobs.edit', [$madrasah, $job]) }}" class="link">{{ __('ui.common.edit') }}</a>
                            <form action="{{ route('rep.jobs.destroy', [$madrasah, $job]) }}" method="POST" class="inline" data-confirm="{{ __('ui.rep.job_delete_confirm') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link text-red-700">{{ __('ui.common.delete') }}</button>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
        <p class="mt-3"><a href="{{ route('rep.jobs.create', $madrasah) }}" class="btn-outline btn-sm">{{ __('ui.rep.new_job') }}</a></p>
    </section>

    {{-- Recent notices --}}
    <section class="mt-6 card p-4">
        <h2 class="section-title">{{ __('ui.rep.recent_notices') }}</h2>
        @if($notices->isEmpty())
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_notices') }}</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach($notices as $notice)
                    <li class="rounded-xl bg-stone-50 px-4 py-2 text-sm ring-1 ring-line">
                        <span class="font-semibold">{{ $notice->title }}</span>
                        <span class="text-stone-500">— {{ __('ui.status.'.$notice->status) }}</span>
                        {{-- Only drafts can be edited/deleted by the rep. --}}
                        @if($notice->status === 'draft')
                            <span class="ml-2 inline-flex items-center gap-2">
                                <a href="{{ route('rep.notices.edit', [$madrasah, $notice]) }}" class="link">{{ __('ui.common.edit') }}</a>
                                <form action="{{ route('rep.notices.destroy', [$madrasah, $notice]) }}" method="POST" class="inline" data-confirm="{{ __('ui.rep.notice_delete_confirm') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="link text-red-700">{{ __('ui.common.delete') }}</button>
                                </form>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
@endsection
