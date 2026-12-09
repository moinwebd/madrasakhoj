@extends('layouts.app')

@section('title', __('ui.premium.admin_requests') . ' — ' . __('ui.site_name'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.premium.admin_requests') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.premium.requests_intro') }}</p>

<div class="mt-4">
    <a href="{{ route('admin.premium-requests.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ __('ui.premium.new_request_admin') }}</a>
    <a href="{{ route('admin.premium-plans.index') }}" class="ml-2 rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-800 ring-1 ring-emerald-300">{{ __('ui.premium.admin_plans') }}</a>
</div>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.premium.pending_requests') }} ({{ \App\Support\Numbers::count($pending->count()) }})</h2>
    @if($pending->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.premium.no_pending_requests') }}</p>
    @else
        <ul class="mt-3 space-y-3">
            @foreach($pending as $premiumRequest)
                <li class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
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
                            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ __('ui.premium.approve') }}</button>
                        </form>
                        <form action="{{ route('admin.premium-requests.reject', $premiumRequest) }}" method="POST" class="inline-flex items-center gap-2">
                            @csrf
                            <input name="admin_notes" type="text" maxlength="1000" placeholder="{{ __('ui.premium.reject_note_placeholder') }}" class="rounded-lg border px-3 py-2 text-sm">
                            <button type="submit" class="rounded-lg bg-white px-4 py-2 text-sm font-bold text-red-700 ring-1 ring-red-300">{{ __('ui.premium.reject') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.premium.decided_requests') }}</h2>
    @if($decided->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.premium.no_decided_requests') }}</p>
    @else
        <ul class="mt-3 space-y-2">
            @foreach($decided as $premiumRequest)
                <li class="rounded-lg bg-white px-4 py-3 text-sm shadow-sm ring-1 ring-stone-100">
                    <span class="font-semibold text-emerald-900">{{ $premiumRequest->madrasah->displayName() }}</span>
                    — {{ $premiumRequest->plan->name }}
                    · {{ $premiumRequest->statusLabel() }}
                    @if($premiumRequest->isActive())
                        · {{ __('ui.premium.expires') }}: {{ $premiumRequest->expires_at->format('d/m/Y') }}
                    @endif
                    @if($premiumRequest->price_bdt !== null)
                        · {{ __('ui.premium.price') }}: ৳{{ \App\Support\Numbers::format($premiumRequest->price_bdt) }}
                    @endif
                    <span class="text-xs text-stone-400">· {{ $premiumRequest->reviewedBy?->name ?? '' }} {{ $premiumRequest->reviewed_at?->format('d/m/Y') }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
