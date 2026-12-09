@extends('layouts.app')

@section('title', __('ui.errors.404_title'))
@section('robots', 'noindex')

@section('content')
<section class="mx-auto max-w-xl rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
    <p class="text-5xl font-bold text-emerald-900">{{ \App\Support\Numbers::format(404) }}</p>
    <h1 class="mt-3 text-2xl font-bold text-emerald-950">{{ __('ui.errors.404_heading') }}</h1>
    <p class="mt-2 text-stone-600">{{ __('ui.errors.404_text') }}</p>
    <a href="{{ route('home') }}" class="mt-6 inline-block rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">{{ __('ui.common.back_to_home') }}</a>
</section>
@endsection
