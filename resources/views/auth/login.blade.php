@extends('layouts.app')

@section('title', __('ui.auth.login_title'))
@section('meta_description', __('ui.auth.login_meta'))
@section('robots', 'noindex, nofollow')

@section('content')
<section class="card mx-auto max-w-md p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.auth.login_heading') }}</h1>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.auth.login_note') }}</p>

    @if(session('status'))
        <div class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-emerald-100">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="field-label">{{ __('ui.auth.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="field" autocomplete="email">
        </div>
        <div>
            <label for="password" class="field-label">{{ __('ui.auth.password') }}</label>
            <div class="relative">
                <input id="password" type="password" name="password" required
                       class="field pr-11" autocomplete="current-password">
                @include('partials.password-toggle')
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="remember"> {{ __('ui.auth.remember') }}
        </label>
        <button type="submit" class="w-full rounded-lg bg-emerald-800 px-6 py-3 font-semibold text-white">{{ __('ui.auth.login_btn') }}</button>
        <p class="mt-4 text-center text-sm text-stone-500"><a href="{{ route('password.request') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.auth.forgot_password_link') }}</a></p>
        <p class="mt-2 text-center text-sm text-stone-500">{{ __('ui.auth.no_account') }} <a href="{{ route('rep.register') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.auth.register_link') }}</a></p>
    </form>
</section>
@endsection
