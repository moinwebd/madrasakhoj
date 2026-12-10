@extends('layouts.app')

@section('title', __('ui.errors.500_title'))
@section('robots', 'noindex')

@section('content')
<section class="card mx-auto max-w-xl p-8 text-center">
    <p class="text-5xl font-bold text-emerald-900">{{ \App\Support\Numbers::format(500) }}</p>
    <h1 class="mt-3 text-2xl font-semibold text-emerald-950">{{ __('ui.errors.500_heading') }}</h1>
    <p class="mt-2 text-stone-600">{{ __('ui.errors.500_text') }}</p>
    <a href="{{ route('home') }}" class="mt-6 inline-block rounded-lg bg-emerald-800 px-6 py-3 font-semibold text-white">{{ __('ui.common.back_to_home') }}</a>
</section>
@endsection
