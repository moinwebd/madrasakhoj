@extends('layouts.app')

@section('title', __('ui.auth.forgot_title'))
@section('meta_description', __('ui.auth.forgot_meta'))
@section('robots', 'noindex, nofollow')

@section('content')
<section class="card mx-auto max-w-md p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.auth.forgot_heading') }}</h1>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.auth.forgot_note') }}</p>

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

    <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="field-label">{{ __('ui.auth.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="field" autocomplete="email">
        </div>
        <button type="submit" class="w-full rounded-lg bg-emerald-800 px-6 py-3 font-semibold text-white">{{ __('ui.auth.forgot_btn') }}</button>
        <p class="mt-4 text-center text-sm text-stone-500"><a href="{{ route('login') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.auth.back_to_login') }}</a></p>
    </form>
</section>
@endsection
