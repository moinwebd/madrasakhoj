@extends('layouts.admin')

@section('title', __('ui.premium.admin_requests') . ' — ' . __('ui.site_name'))
@section('admin_heading', __('ui.premium.admin_requests'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.premium.admin_requests') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.premium.requests_intro') }}</p>

<div class="mt-4">
    <a href="{{ route('admin.premium-requests.create') }}" class="btn-primary btn-sm">{{ __('ui.premium.new_request_admin') }}</a>
    <a href="{{ route('admin.premium-plans.index') }}" class="ml-2 rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-800 ring-1 ring-emerald-300">{{ __('ui.premium.admin_plans') }}</a>
</div>

<section class="mt-8">
    <h2 class="section-title">{{ __('ui.premium.pending_requests') }} ({{ \App\Support\Numbers::count($pending->count()) }})</h2>
    @if($pending->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.premium.no_pending_requests')])
    @else
        <ul class="mt-3 space-y-3">
            @foreach($pending as $premiumRequest)
                <li class="card p-4">
                    <p class="font-semibold text-emerald-900">
                        <a href="{{ route('madrasahs.show', $premiumRequest->madrasah->slug) }}" class="hover:underline">{{ $premiumRequest->madrasah->displayName() }}</a>
                        — {{ $premiumRequest->plan->name }} ({{ $premiumRequest->plan->priceLabel() }} · {{ \App\Support\Numbers::format($premiumRequest->plan->duration_days) }} {{ __('ui.premium.days') }})
                    </p>
                    <p class="mt-1 text-sm text-stone-600">
                        {{ __('ui.premium.payment_method') }}: {{ $premiumRequest->paymentMethodLabel() ?? '—' }}
                        · {{ __('ui.premium.trx_id') }}: {{ $premiumRequest->trx_id ?? '—' }}
                        · {{ __('ui.premium.requested_by') }}: {{ $premiumRequest->user?->name ?? '—' }}
                        · {{ $premiumRequest->created_at->format('d/m/Y') }}
                    </p>
                    @if($premiumRequest->admin_notes)
                        <p class="mt-1 text-sm text-stone-600">{{ $premiumRequest->admin_notes }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <form action="{{ route('admin.premium-requests.approve', $premiumRequest) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="btn-primary btn-sm">{{ __('ui.premium.approve') }}</button>
                        </form>
                        <form action="{{ route('admin.premium-requests.reject', $premiumRequest) }}" method="POST" class="inline-flex items-center gap-2">
                            @csrf
                            <input name="admin_notes" type="text" maxlength="1000" aria-label="{{ __('ui.premium.reject_note_placeholder') }}" placeholder="{{ __('ui.premium.reject_note_placeholder') }}" class="field py-1.5 text-sm">
                            <button type="submit" class="btn-outline-danger btn-sm">{{ __('ui.premium.reject') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="section-title">{{ __('ui.premium.decided_requests') }}</h2>
    @if($decided->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.premium.no_decided_requests')])
    @else
        <ul class="mt-3 space-y-2">
            @foreach($decided as $premiumRequest)
                <li class="card px-4 py-3 text-sm">
                    <span class="font-semibold text-emerald-900">{{ $premiumRequest->madrasah->displayName() }}</span>
                    — {{ $premiumRequest->plan->name }}
                    · {{ $premiumRequest->statusLabel() }}
                    @if($premiumRequest->isActive())
                        · {{ __('ui.premium.expires') }}: {{ $premiumRequest->expires_at->format('d/m/Y') }}
                    @endif
                    @if($premiumRequest->price_bdt !== null)
                        · {{ __('ui.premium.price') }}: ৳{{ \App\Support\Numbers::format($premiumRequest->price_bdt) }}
                    @endif
                    <span class="text-xs text-stone-600">· {{ $premiumRequest->reviewedBy?->name ?? '' }} {{ $premiumRequest->reviewed_at?->format('d/m/Y') }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
