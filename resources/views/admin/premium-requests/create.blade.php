@extends('layouts.admin')

@section('title', __('ui.premium.new_request_admin') . ' — ' . __('ui.site_name'))
@section('admin_heading', __('ui.premium.new_request_admin'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.premium.new_request_admin') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.premium.new_request_admin_hint') }}</p>

<form action="{{ route('admin.premium-requests.store') }}" method="POST" class="card mt-6 max-w-xl space-y-4 p-5">
    @csrf

    <div>
        <label for="madrasah_id" class="field-label">{{ __('ui.premium.madrasah') }}</label>
        <select id="madrasah_id" name="madrasah_id" required class="field">
            <option value="">{{ __('ui.premium.choose_madrasah') }}</option>
            @foreach($madrasahs as $madrasah)
                <option value="{{ $madrasah->id }}" @selected(old('madrasah_id') == $madrasah->id)>{{ $madrasah->displayName() }}</option>
            @endforeach
        </select>
        @error('madrasah_id')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="premium_plan_id" class="field-label">{{ __('ui.premium.plan') }}</label>
        <select id="premium_plan_id" name="premium_plan_id" required class="field">
            @foreach($plans as $plan)
                <option value="{{ $plan->id }}" @selected(old('premium_plan_id') == $plan->id)>{{ $plan->name }} — {{ $plan->priceLabel() }} · {{ \App\Support\Numbers::format($plan->duration_days) }} {{ __('ui.premium.days') }}</option>
            @endforeach
        </select>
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

    <div>
        <label for="admin_notes" class="field-label">{{ __('ui.premium.admin_notes') }}</label>
        <textarea id="admin_notes" name="admin_notes" maxlength="1000" rows="2" class="field">{{ old('admin_notes') }}</textarea>
    </div>

    <button type="submit" class="btn-primary">{{ __('ui.common.save') }}</button>
    <a href="{{ route('admin.premium-requests.index') }}" class="ml-2 text-sm text-stone-600 underline">{{ __('ui.common.cancel') }}</a>
</form>
@endsection
