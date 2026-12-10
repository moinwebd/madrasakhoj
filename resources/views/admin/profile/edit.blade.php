@extends('layouts.admin')

@section('title', __('ui.admin.profile_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.profile_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.profile_title') }}</h1>
    <p class="page-sub">{{ __('ui.admin.profile_intro') }}</p>
</div>

@if($errors->any())
    <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.profile.update') }}" method="POST" class="card mt-6 max-w-2xl space-y-4 p-6">
    @csrf
    @method('PUT')

    <div>
        <label for="name" class="field-label">{{ __('ui.admin.profile_name') }} *</label>
        <input id="name" type="text" name="name" value="{{ old('name', $admin->name) }}" required maxlength="255" class="field">
    </div>
    <div>
        <label for="email" class="field-label">{{ __('ui.auth.email') }} *</label>
        <input id="email" type="email" name="email" value="{{ old('email', $admin->email) }}" required maxlength="255" class="field" autocomplete="email">
    </div>

    <hr class="border-line">

    <p class="text-sm font-semibold text-emerald-950">{{ __('ui.admin.profile_password_section') }}</p>
    <p class="text-sm text-stone-500">{{ __('ui.admin.profile_password_note') }}</p>
    <div>
        <label for="current_password" class="field-label">{{ __('ui.admin.profile_current_password') }}</label>
        <div class="relative">
            <input id="current_password" type="password" name="current_password" class="field pr-11" autocomplete="current-password">
            @include('partials.password-toggle')
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="password" class="field-label">{{ __('ui.admin.profile_new_password') }}</label>
            <div class="relative">
                <input id="password" type="password" name="password" minlength="8" class="field pr-11" autocomplete="new-password">
                @include('partials.password-toggle')
            </div>
            <p class="mt-1 text-xs text-stone-500">{{ __('ui.auth.password_hint') }}</p>
        </div>
        <div>
            <label for="password_confirmation" class="field-label">{{ __('ui.auth.password_again') }}</label>
            <div class="relative">
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" class="field pr-11" autocomplete="new-password">
                @include('partials.password-toggle')
            </div>
        </div>
    </div>

    <div class="flex gap-2">
        <button type="submit" class="btn-primary">{{ __('ui.common.save') }}</button>
        <a href="{{ route('admin.dashboard') }}" class="btn-outline">{{ __('ui.common.cancel') }}</a>
    </div>
</form>
@endsection
