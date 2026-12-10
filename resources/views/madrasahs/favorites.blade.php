@extends('layouts.app')

@section('title', __('ui.favorites.title'))
@section('meta_description', __('ui.favorites.meta'))
@section('canonical', url('/pochondo'))
@section('og_url', url('/pochondo'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ __('ui.favorites.heading') }}</h1>
<p class="page-sub">{{ __('ui.favorites.intro') }}</p>

@if($madrasahs->isEmpty())
    <div class="card mt-6 p-8 text-center">
        <p class="text-lg font-semibold text-emerald-950">{{ __('ui.favorites.empty_title') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.favorites.empty_hint') }}</p>
        <p class="mt-4"><a href="{{ route('madrasahs.index') }}" class="btn-primary">{{ __('ui.nav.search_madrasahs') }}</a></p>
    </div>
@else
    <p class="mt-4 text-sm text-stone-500">{{ trans_choice('ui.counts.favorited_madrasahs', $madrasahs->count(), ['count' => \App\Support\Numbers::format($madrasahs->count())]) }}</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            @include('partials.madrasah-card', ['madrasah' => $madrasah, 'variant' => 'favorite'])
        @endforeach
    </div>
@endif
@endsection
