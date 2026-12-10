@extends('layouts.app')

@section('title', __('ui.auth.reset_title'))
@section('meta_description', __('ui.auth.reset_meta'))

@section('content')
<section class="card mx-auto max-w-md p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.auth.reset_heading') }}</h1>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.auth.reset_note') }}</p>

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label for="email" class="field-label">{{ __('ui.auth.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                   class="field" autocomplete="email">
        </div>
        <div>
            <label for="password" class="field-label">{{ __('ui.auth.new_password') }} *</label>
            <div class="relative">
                <input id="password" type="password" name="password" required minlength="8"
                       class="field pr-11" autocomplete="new-password">
                @include('partials.password-toggle')
            </div>
            <p class="mt-1 text-xs text-stone-500">{{ __('ui.auth.password_hint') }}</p>
        </div>
        <div>
            <label for="password_confirmation" class="field-label">{{ __('ui.auth.password_confirm') }} *</label>
            <div class="relative">
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                       class="field pr-11" autocomplete="new-password">
                @include('partials.password-toggle')
            </div>
        </div>
        <button type="submit" class="w-full rounded-lg bg-emerald-800 px-6 py-3 font-semibold text-white">{{ __('ui.auth.reset_btn') }}</button>
        <p class="mt-4 text-center text-sm text-stone-500"><a href="{{ route('login') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.auth.back_to_login') }}</a></p>
    </form>
</section>
@endsection
