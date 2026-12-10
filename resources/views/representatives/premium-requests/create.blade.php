@extends('layouts.app')

@section('title', __('ui.premium.request_heading') . ' — ' . __('ui.site_name'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.premium.request_heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ $madrasah->displayName() }} — {{ __('ui.premium.request_intro') }}</p>
<p class="mt-2 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-900">{{ __('ui.premium.manual_payment_note') }}</p>

@if($active->isNotEmpty())
    <section class="mt-6 card p-4">
        <h2 class="font-semibold text-emerald-950">{{ __('ui.premium.active_premium') }}</h2>
        <ul class="mt-2 space-y-1 text-sm">
            @foreach($active as $premiumRequest)
                <li>{{ $premiumRequest->plan->name }} · {{ __('ui.premium.expires') }}: {{ $premiumRequest->expires_at->format('d/m/Y') }}</li>
            @endforeach
        </ul>
    </section>
@endif

@if($pending->isNotEmpty())
    <section class="mt-6 card p-4">
        <h2 class="font-semibold text-emerald-950">{{ __('ui.premium.pending_requests') }}</h2>
        <ul class="mt-2 space-y-1 text-sm">
            @foreach($pending as $premiumRequest)
                <li>{{ $premiumRequest->plan->name }} · {{ $premiumRequest->created_at->format('d/m/Y') }}</li>
            @endforeach
        </ul>
    </section>
@endif

@if($madrasah->verified)
    <form action="{{ route('rep.premium-requests.store', $madrasah) }}" method="POST" class="card mt-6 max-w-xl space-y-4 p-5">
        @csrf

        <div>
            <label for="premium_plan_id" class="field-label">{{ __('ui.premium.plan') }}</label>
            <select id="premium_plan_id" name="premium_plan_id" required class="field">
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" @selected(old('premium_plan_id') == $plan->id)>{{ $plan->name }} — {{ $plan->priceLabel() }} · {{ \App\Support\Numbers::format($plan->duration_days) }} {{ __('ui.premium.days') }}</option>
                @endforeach
            </select>
            <p class="field-hint">{{ __('ui.premium.map_free_note') }}</p>
            @error('premium_plan_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="payment_method" class="field-label">{{ __('ui.premium.payment_method') }}</label>
                <select id="payment_method" name="payment_method" class="field">
                    <option value="">{{ __('ui.premium.payment_later') }}</option>
                    @foreach(\App\Models\PremiumRequest::PAYMENT_METHODS as $key => $label)
                        <option value="{{ $key }}" @selected(old('payment_method') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="trx_id" class="field-label">{{ __('ui.premium.trx_id') }}</label>
                <input id="trx_id" name="trx_id" type="text" maxlength="100" value="{{ old('trx_id') }}" class="field">
                <p class="field-hint">{{ __('ui.premium.trx_hint') }}</p>
                @error('trx_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 font-semibold text-white">{{ __('ui.premium.request_btn') }}</button>
        <a href="{{ route('rep.dashboard', ['madrasah' => $madrasah->id]) }}" class="ml-2 text-sm text-stone-600 underline">{{ __('ui.common.cancel') }}</a>
    </form>
@else
    <p class="card mt-6 p-4 text-sm font-semibold text-amber-900">{{ __('ui.premium.not_verified') }}</p>
@endif
@endsection
