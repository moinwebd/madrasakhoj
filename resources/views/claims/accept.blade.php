@extends('layouts.app')
@section('title', __('ui.claim.accept_title'))
@section('robots', 'noindex, nofollow')
@section('content')
<section class="card mx-auto max-w-xl p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.claim.accept_heading') }}</h1>
    <p class="mt-2 text-stone-600">{{ __('ui.claim.accept_intro', ['name' => $madrasah?->displayName()]) }}</p>
    @if($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
            <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ request()->fullUrl() }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="name" class="field-label">{{ __('ui.claim.accept_name') }}</label>
            <input id="name" name="name" type="text" required maxlength="255" class="field" value="{{ old('name', $submission->claimant_name) }}">
        </div>
        <div>
            <label for="email" class="field-label">{{ __('ui.claim.accept_email') }}</label>
            <input id="email" name="email" type="email" required maxlength="255" class="field" value="{{ old('email', $submission->claimant_email) }}">
        </div>
        <div>
            <label for="password" class="field-label">{{ __('ui.claim.accept_password') }}</label>
            <input id="password" name="password" type="password" required class="field">
        </div>
        <div>
            <label for="password_confirmation" class="field-label">{{ __('ui.claim.accept_password_confirm') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required class="field">
        </div>
        <button type="submit" class="btn-primary w-full">{{ __('ui.claim.accept_submit') }}</button>
    </form>
</section>
@endsection
