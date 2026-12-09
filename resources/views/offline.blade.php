@extends('layouts.app')

@section('title', __('ui.pwa.offline_title'))
@section('robots', 'noindex')

@section('content')
<section class="mx-auto max-w-xl rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
    <h1 class="mt-3 text-2xl font-bold text-emerald-950">{{ __('ui.pwa.offline_heading') }}</h1>
    <p class="mt-2 text-stone-600">{{ __('ui.pwa.offline_text') }}</p>
    <a href="{{ route('home') }}" class="mt-6 inline-block rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">{{ __('ui.pwa.offline_retry') }}</a>
</section>
@endsection
