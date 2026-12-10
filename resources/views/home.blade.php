@extends('layouts.app')

@section('title', __('ui.seo.site_title'))
@section('meta_description', __('ui.seo.home_desc'))
@section('canonical', url('/'))
@section('og_url', url('/'))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'মাদ্রাসাখোঁজ',
    'alternateName' => 'MadrasaKhoj',
    'url' => url('/'),
    'inLanguage' => app()->getLocale(),
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => url('/madrasahs').'?q={search_term_string}',
        'query-input' => 'required name=search_term_string',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@endpush

@section('content')
{{-- Hero: solid deep emerald, left-aligned, with the search as a white
     card and a real-numbers strip underneath. No gradients, no
     decoration — the search is the product. --}}
<section class="rounded-3xl bg-emerald-900 px-6 py-10 text-white sm:px-10 sm:py-12">
    <p class="text-xs font-bold tracking-[0.16em] text-amber-300 uppercase">{{ __('ui.home.eyebrow') }}</p>
    <h1 class="mt-3 max-w-2xl text-3xl font-bold sm:text-[2.6rem] sm:leading-[1.25]">{{ __('ui.home.heading') }}</h1>
    <p class="mt-3 max-w-xl text-[15px] leading-relaxed text-emerald-100">{{ __('ui.home.subheading') }}</p>

    <form action="{{ route('madrasahs.index') }}" method="GET" class="mt-7 flex max-w-3xl flex-col gap-2 rounded-2xl bg-white p-2 shadow-lg sm:flex-row sm:items-center" role="search">
        <label class="flex min-w-0 flex-1 items-center gap-2 px-2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5 shrink-0 text-emerald-700" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" name="q" placeholder="{{ __('ui.home.search_placeholder') }}" class="min-w-0 flex-1 bg-transparent py-2.5 text-[15px] text-stone-900 placeholder:text-stone-400 focus:outline-none" aria-label="{{ __('ui.home.search_aria') }}">
        </label>
        <select name="district" class="rounded-xl bg-emerald-50/70 px-3 py-2.5 text-[15px] text-stone-900 focus:outline-none sm:max-w-56" aria-label="{{ __('ui.home.district_aria') }}">
            <option value="">{{ __('ui.home.all_districts') }}</option>
            @foreach($districts as $district)
                <option value="{{ $district->slug }}">{{ $district->displayName() }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-gold shrink-0">{{ __('ui.common.search') }}</button>
    </form>

    <dl class="mt-8 flex flex-wrap gap-x-8 gap-y-3 border-t border-white/15 pt-6 text-sm">
        @if($totalMadrasahs > 0)
        <div>
            <dt class="text-emerald-200">{{ __('ui.home.total_prefix') }}</dt>
            <dd class="text-xl font-bold text-white">{{ \App\Support\Numbers::count($totalMadrasahs) }} {{ trans_choice('ui.home.total_suffix', $totalMadrasahs) }}</dd>
        </div>
        @else
        <div>
            <dd class="text-sm text-emerald-200">{{ __('ui.home.total_none') }}</dd>
        </div>
        @endif
        <div>
            <dt class="text-emerald-200">{{ __('ui.location.district_suffix') }}</dt>
            <dd class="text-xl font-bold text-white">{{ \App\Support\Numbers::format(count($districts)) }}</dd>
        </div>
        <div>
            <dt class="text-emerald-200">{{ __('ui.location.division_suffix') }}</dt>
            <dd class="text-xl font-bold text-white">{{ \App\Support\Numbers::format(count($divisions)) }}</dd>
        </div>
    </dl>
</section>

{{-- Premium listings (paid placements, max 3) — above the map. --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.home_heading')])

{{-- Map: only madrasahs with verified coordinates get a pin. --}}
@if(! empty($mapMarkers))
<section class="mt-10">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="section-title">{{ __('ui.map.heading') }}</h2>
        <p class="text-sm text-stone-500">{{ __('ui.map.note', ['count' => \App\Support\Numbers::format(count($mapMarkers))]) }}</p>
    </div>
    <div class="mt-4">@include('partials.map', ['markers' => $mapMarkers, 'height' => 'h-96', 'id' => 'map-home'])</div>
</section>
@endif

<section class="mt-10">
    <h2 class="section-title">{{ __('ui.home.browse_division') }}</h2>
    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach($divisions as $division)
            <a href="{{ route('madrasahs.index', ['division' => $division->slug]) }}"
               class="card card-hover group flex items-center justify-between gap-2 px-4 py-4">
                <span>
                    <span class="block text-lg font-bold text-emerald-950">{{ $division->displayName() }}</span>
                    <span class="text-sm text-stone-500">{{ trans_choice('ui.counts.madrasahs', $division->madrasahs_count, ['count' => \App\Support\Numbers::format($division->madrasahs_count)]) }}</span>
                </span>
                <span class="text-emerald-700 transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
            </a>
        @endforeach
    </div>
</section>

<section class="mt-10">
    <h2 class="section-title">{{ __('ui.home.browse_type') }}</h2>
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach(\App\Models\Madrasah::TYPES as $key => $label)
            <a href="{{ route('madrasahs.index', ['type' => $key]) }}" class="chip">{{ __('ui.types.'.$key) }}</a>
        @endforeach
    </div>
</section>

<section class="mt-10">
    <h2 class="section-title">{{ __('ui.home.popular_districts') }}</h2>
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach($topDistricts as $district)
            <a href="{{ route('districts.show', $district->slug) }}" class="chip">{{ $district->madrasahsLabel() }}@if($district->madrasahs_count > 0) <span class="text-stone-400">({{ \App\Support\Numbers::format($district->madrasahs_count) }})</span>@endif</a>
        @endforeach
    </div>
</section>

<section class="mt-10">
    <h2 class="section-title">{{ __('ui.home.city_madrasahs') }}</h2>
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach($cities as $city)
            <a href="{{ route('cities.show', $city->slug) }}" class="chip">{{ $city->madrasahsLabel() }}</a>
        @endforeach
    </div>
</section>

<section class="mt-10">
    <h2 class="section-title">{{ __('ui.home.all_districts_browse') }}</h2>
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach($districts as $district)
            <a href="{{ route('districts.show', $district->slug) }}" class="chip">{{ $district->displayName() }}</a>
        @endforeach
    </div>
</section>
@endsection
