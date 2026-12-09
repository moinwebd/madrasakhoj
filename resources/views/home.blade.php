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
<section class="rounded-2xl bg-emerald-900 px-5 py-10 text-center text-white sm:px-10">
    <h1 class="text-3xl font-bold leading-snug sm:text-4xl">{{ __('ui.home.heading') }}</h1>
    <p class="mt-2 text-emerald-100">{{ __('ui.home.subheading') }}</p>

    <form action="{{ route('madrasahs.index') }}" method="GET" class="mx-auto mt-6 flex max-w-2xl flex-col gap-2 sm:flex-row">
        <input type="text" name="q" placeholder="{{ __('ui.home.search_placeholder') }}" class="min-w-0 flex-1 rounded-lg px-4 py-3 text-stone-900" aria-label="{{ __('ui.home.search_aria') }}">
        <select name="district" class="rounded-lg px-4 py-3 text-stone-900" aria-label="{{ __('ui.home.district_aria') }}">
            <option value="">{{ __('ui.home.all_districts') }}</option>
            @foreach($districts as $district)
                <option value="{{ $district->slug }}">{{ $district->displayName() }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-amber-400 px-6 py-3 font-bold text-emerald-950">{{ __('ui.common.search') }}</button>
    </form>

    @if($totalMadrasahs > 0)
        <p class="mt-4 text-sm text-emerald-200">{{ __('ui.home.total_prefix') }} <strong class="text-white">{{ \App\Support\Numbers::count($totalMadrasahs) }}</strong> {{ trans_choice('ui.home.total_suffix', $totalMadrasahs) }}</p>
    @else
        <p class="mt-4 text-sm text-emerald-200">{{ __('ui.home.total_none') }}</p>
    @endif
</section>

{{-- Premium listings (paid placements, max 3) — above the map. --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.home_heading')])

{{-- Map: only madrasahs with verified coordinates get a pin. --}}
@if(! empty($mapMarkers))
<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.map.heading') }}</h2>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.map.note', ['count' => \App\Support\Numbers::format(count($mapMarkers))]) }}</p>
    <div class="mt-3">@include('partials.map', ['markers' => $mapMarkers, 'height' => 'h-96', 'id' => 'map-home'])</div>
</section>
@endif

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.home.browse_division') }}</h2>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach($divisions as $division)
            <a href="{{ route('madrasahs.index', ['division' => $division->slug]) }}"
               class="rounded-xl border border-emerald-100 bg-white px-4 py-4 hover:border-emerald-400">
                <span class="block text-lg font-bold text-emerald-900">{{ $division->displayName() }}</span>
                <span class="text-sm text-stone-500">{{ trans_choice('ui.counts.madrasahs', $division->madrasahs_count, ['count' => \App\Support\Numbers::format($division->madrasahs_count)]) }}</span>
            </a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.home.browse_type') }}</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach(\App\Models\Madrasah::TYPES as $key => $label)
            <a href="{{ route('madrasahs.index', ['type' => $key]) }}"
               class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-emerald-900 shadow-sm ring-1 ring-emerald-100 hover:ring-emerald-400">{{ __('ui.types.'.$key) }}</a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.home.popular_districts') }}</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($topDistricts as $district)
            <a href="{{ route('districts.show', $district->slug) }}"
               class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-emerald-900 shadow-sm ring-1 ring-emerald-100 hover:ring-emerald-400">{{ $district->madrasahsLabel() }}@if($district->madrasahs_count > 0) ({{ \App\Support\Numbers::format($district->madrasahs_count) }})@endif</a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.home.city_madrasahs') }}</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($cities as $city)
            <a href="{{ route('cities.show', $city->slug) }}"
               class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $city->madrasahsLabel() }}</a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.home.all_districts_browse') }}</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($districts as $district)
            <a href="{{ route('districts.show', $district->slug) }}"
               class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $district->displayName() }}</a>
        @endforeach
    </div>
</section>
@endsection
