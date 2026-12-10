@extends('layouts.admin')

@section('title', ($plan->exists ? __('ui.premium.edit_plan') : __('ui.premium.new_plan')) . ' — ' . __('ui.site_name'))
@section('admin_heading', $plan->exists ? __('ui.premium.edit_plan') : __('ui.premium.new_plan'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ $plan->exists ? __('ui.premium.edit_plan') : __('ui.premium.new_plan') }}</h1>

<form action="{{ $plan->exists ? route('admin.premium-plans.update', $plan) : route('admin.premium-plans.store') }}" method="POST" class="card mt-6 max-w-xl space-y-4 p-5">
    @csrf
    @if($plan->exists) @method('PUT') @endif

    <div>
        <label for="placement" class="field-label">{{ __('ui.premium.placement') }}</label>
        <select id="placement" name="placement" required class="field">
            @foreach(\App\Models\PremiumPlan::PLACEMENTS as $key => $label)
                <option value="{{ $key }}" @selected(old('placement', $plan->placement) === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('placement')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="name" class="field-label">{{ __('ui.premium.plan_name') }}</label>
        <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $plan->name) }}" class="field">
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="price_bdt" class="field-label">{{ __('ui.premium.price_bdt') }}</label>
            <input id="price_bdt" name="price_bdt" type="number" required min="0" max="1000000" value="{{ old('price_bdt', $plan->price_bdt ?? 0) }}" class="field">
            <p class="field-hint">{{ __('ui.premium.price_hint') }}</p>
            @error('price_bdt')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="duration_days" class="field-label">{{ __('ui.premium.duration_days') }}</label>
            <input id="duration_days" name="duration_days" type="number" required min="1" max="365" value="{{ old('duration_days', $plan->duration_days ?? 30) }}" class="field">
            @error('duration_days')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="max_slots" class="field-label">{{ __('ui.premium.max_slots') }}</label>
        <input id="max_slots" name="max_slots" type="number" required min="1" max="10" value="{{ old('max_slots', $plan->max_slots ?? 3) }}" class="field">
        @error('max_slots')<p class="field-error">{{ $message }}</p>@enderror
    </div>

    <label class="flex items-center gap-2 text-sm font-semibold">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active ?? true))> {{ __('ui.premium.is_active') }}
    </label>

    <button type="submit" class="btn-primary">{{ __('ui.common.save') }}</button>
    <a href="{{ route('admin.premium-plans.index') }}" class="ml-2 text-sm text-stone-600 underline">{{ __('ui.common.cancel') }}</a>
</form>
@endsection
