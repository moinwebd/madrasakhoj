@extends('layouts.app')

@section('title', __('ui.favorites.title'))
@section('meta_description', __('ui.favorites.meta'))
@section('canonical', url('/pochondo'))
@section('og_url', url('/pochondo'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.favorites.heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.favorites.intro') }}</p>

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">{{ __('ui.favorites.empty_title') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.favorites.empty_hint') }}</p>
        <p class="mt-4"><a href="{{ route('madrasahs.index') }}" class="rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white">{{ __('ui.nav.search_madrasahs') }}</a></p>
    </div>
@else
    <p class="mt-4 text-sm text-stone-500">{{ trans_choice('ui.counts.favorited_madrasahs', $madrasahs->count(), ['count' => \App\Support\Numbers::format($madrasahs->count())]) }}</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                <div class="mt-0">
                    <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $madrasah->typeLabel() }}</span>
                    @if($madrasah->levelLabel())
                        <span class="ml-1 inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">{{ $madrasah->levelLabel() }}</span>
                    @endif
                </div>
                <h2 class="mt-3 text-lg font-bold leading-snug text-emerald-950">
                    <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="hover:underline">{{ $madrasah->displayName() }}</a>
                </h2>
                @if($madrasah->secondaryName())
                    <p class="text-sm text-stone-500">{{ $madrasah->secondaryName() }}</p>
                @endif
                <p class="mt-2 text-sm text-stone-600">{{ $madrasah->district?->displayName() }}@if($madrasah->division), {{ $madrasah->division->displayName() }} {{ __('ui.location.division_suffix') }}@endif</p>
                @if($madrasah->admission_open)
                    <p class="mt-2 text-sm font-semibold text-emerald-700">{{ __('ui.listing.admission_open') }}</p>
                @endif
                <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST" class="mt-4">
                    @csrf
                    <button type="submit" class="text-sm font-bold text-amber-600 hover:underline">{{ __('ui.favorites.remove') }}</button>
                </form>
            </div>
        @endforeach
    </div>
@endif
@endsection
