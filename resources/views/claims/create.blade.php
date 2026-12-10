@extends('layouts.app')

@section('title', __('ui.claim.title', ['name' => $madrasah->displayName()]))
@section('meta_description', __('ui.claim.meta'))

@section('content')
<section class="card mx-auto max-w-2xl p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.claim.heading') }}</h1>
    <p class="mt-1 text-stone-600">
        <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="link">{{ $madrasah->displayName() }}</a>
        — {{ $madrasah->district?->displayName() }}
    </p>
    <p class="mt-2 text-sm text-stone-500">{{ __('ui.claim.intro') }}</p>

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('claims.store', $madrasah->slug) }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="claimant_name" class="field-label">{{ __('ui.claim.your_name') }} *</label>
            <input id="claimant_name" type="text" name="claimant_name" value="{{ old('claimant_name') }}" required maxlength="255"
                   class="field">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="claimant_phone" class="field-label">{{ __('ui.claim.phone') }} *</label>
                <input id="claimant_phone" type="text" name="claimant_phone" value="{{ old('claimant_phone') }}" maxlength="50"
                       class="field">
                <p class="field-hint">{{ __('ui.claim.phone_hint') }}</p>
            </div>
            <div>
                <label for="claimant_email" class="field-label">{{ __('ui.claim.email') }}</label>
                <input id="claimant_email" type="email" name="claimant_email" value="{{ old('claimant_email') }}" maxlength="255"
                       class="field">
            </div>
        </div>
        <div>
            <label for="relation" class="field-label">{{ __('ui.claim.relation') }} *</label>
            <input id="relation" type="text" name="relation" value="{{ old('relation') }}" required maxlength="255"
                   class="field" placeholder="{{ __('ui.claim.relation_ph') }}">
        </div>
        <div>
            <label for="message" class="field-label">{{ __('ui.claim.details') }} *</label>
            <textarea id="message" name="message" rows="4" required maxlength="2000"
                      class="field" placeholder="{{ __('ui.claim.details_ph') }}">{{ old('message') }}</textarea>
        </div>
        <button type="submit" class="btn-primary">{{ __('ui.claim.submit_btn') }}</button>
    </form>
</section>
@endsection
