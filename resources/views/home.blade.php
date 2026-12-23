@extends('layouts.app')

@section('title', __('ui.seo.site_title'))
@section('meta_description', __('ui.seo.home_desc'))
@section('canonical', url('/'))
@section('og_url', url('/'))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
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
{{-- Hero: solid deep emerald, left-aligned. The search is the product:
     a tall, focused instrument with a gold submit button, and the real
     directory numbers underneath. No gradients, no decoration. --}}
<section class="rounded-3xl bg-emerald-900 px-6 py-10 text-white sm:px-10 sm:py-14">
    <span class="block h-1 w-14 rounded-full bg-amber-400" aria-hidden="true"></span>
    <p class="mt-5 text-xs font-bold tracking-[0.16em] text-amber-300 uppercase">{{ __('ui.home.eyebrow') }}</p>
    <h1 class="mt-3 max-w-2xl text-3xl font-semibold sm:text-[2.75rem] sm:leading-[1.25]">{{ __('ui.home.heading') }}</h1>
    <p class="mt-3 max-w-xl text-[15px] leading-relaxed text-emerald-100">{{ __('ui.home.subheading') }}</p>

    <form action="{{ route('madrasahs.index') }}" method="GET" class="mt-8 flex max-w-3xl flex-col gap-2 rounded-2xl bg-white p-2 shadow-[0_16px_40px_rgba(18,42,30,0.22)] focus-within:ring-2 focus-within:ring-amber-300/80 sm:flex-row sm:items-center" role="search">
        <label class="flex min-w-0 flex-1 items-center gap-2.5 px-2">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5 shrink-0 text-emerald-700" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" name="q" placeholder="{{ __('ui.home.search_placeholder') }}" class="min-w-0 flex-1 bg-transparent py-3 text-[15px] text-stone-900 placeholder:text-stone-600 focus:outline-none" aria-label="{{ __('ui.home.search_aria') }}">
        </label>
        <span class="hidden h-8 w-px bg-stone-200 sm:block" aria-hidden="true"></span>
        <select name="district" class="rounded-xl bg-emerald-50/70 px-3 py-3 text-[15px] text-stone-900 focus:outline-none sm:max-w-56" aria-label="{{ __('ui.home.district_aria') }}">
            <option value="">{{ __('ui.home.all_districts') }}</option>
            @foreach($districts as $district)
                <option value="{{ $district->slug }}">{{ $district->displayName() }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-gold shrink-0 px-6">{{ __('ui.common.search') }}</button>
    </form>

    <dl class="mt-9 grid grid-cols-3 gap-4 border-t border-white/15 pt-7">
        @if($totalMadrasahs > 0)
        <div>
            <dt class="text-[13px] font-semibold text-emerald-200">{{ __('ui.home.total_prefix') }}</dt>
            <dd class="mt-1 text-xl font-semibold text-white sm:text-2xl">{{ \App\Support\Numbers::count($totalMadrasahs) }} <span class="text-base font-semibold text-emerald-100">{{ trans_choice('ui.home.total_suffix', $totalMadrasahs) }}</span></dd>
        </div>
        @else
        <div>
            <dd class="text-sm text-emerald-200">{{ __('ui.home.total_none') }}</dd>
        </div>
        @endif
        <div class="border-l border-white/15 pl-4">
            <dt class="text-[13px] font-semibold text-emerald-200">{{ __('ui.location.district_suffix') }}</dt>
            <dd class="mt-1 text-xl font-semibold text-white sm:text-2xl">{{ \App\Support\Numbers::format(count($districts)) }}</dd>
        </div>
        <div class="border-l border-white/15 pl-4">
            <dt class="text-[13px] font-semibold text-emerald-200">{{ __('ui.location.division_suffix') }}</dt>
            <dd class="mt-1 text-xl font-semibold text-white sm:text-2xl">{{ \App\Support\Numbers::format(count($divisions)) }}</dd>
        </div>
    </dl>
</section>

{{-- Premium listings (paid placements, max 3) — above the map. --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.home_heading')])

{{-- Map: only madrasahs with verified coordinates get a pin. The map
     is framed on Bangladesh (data-frame="bangladesh"). --}}
@if(! empty($mapMarkers))
<section class="mt-12">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="section-title text-[1.4rem]">{{ __('ui.map.heading') }}</h2>
            <span class="mt-2 block h-1 w-10 rounded-full bg-amber-400" aria-hidden="true"></span>
        </div>
        <a href="{{ route('madrasahs.index') }}" class="link text-sm">{{ __('ui.common.all_madrasahs') }} →</a>
    </div>
    <p class="page-sub">{{ __('ui.map.note', ['count' => \App\Support\Numbers::format(count($mapMarkers))]) }}</p>
    <div class="mt-4">@include('partials.map', ['markers' => $mapMarkers, 'height' => 'h-[420px] sm:h-[480px]', 'id' => 'map-home', 'frame' => 'bangladesh'])</div>
</section>
@endif

{{-- Divisions: name, real count and a proportional bar (share of the
     largest division) — an honest data visual, no invented numbers. --}}
@php($maxDivisionCount = max(1, $divisions->max('madrasahs_count')))
<section class="mt-12">
    <div>
        <h2 class="section-title text-[1.4rem]">{{ __('ui.home.browse_division') }}</h2>
        <span class="mt-2 block h-1 w-10 rounded-full bg-amber-400" aria-hidden="true"></span>
    </div>
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($divisions as $division)
            <a href="{{ route('madrasahs.index', ['division' => $division->slug]) }}"
               data-reveal style="transition-delay: {{ $loop->index * 60 }}ms"
               class="card card-hover group block p-6">
                <span class="flex items-start justify-between gap-2">
                    <span class="text-xl font-semibold text-emerald-950">{{ $division->displayName() }}</span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-800/10 text-emerald-800 transition group-hover:bg-emerald-800 group-hover:text-white" aria-hidden="true">→</span>
                </span>
                <span class="mt-4 block text-[15px] text-stone-500">{{ trans_choice('ui.counts.madrasahs', $division->madrasahs_count, ['count' => \App\Support\Numbers::format($division->madrasahs_count)]) }}</span>
                <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-stone-100" aria-hidden="true"><span class="block h-full rounded-full bg-amber-400" style="width: {{ max(4, (int) round($division->madrasahs_count / $maxDivisionCount * 100)) }}%"></span></span>
            </a>
        @endforeach
    </div>
</section>

<section class="mt-12">
    <div>
        <h2 class="section-title text-[1.4rem]">{{ __('ui.home.browse_type') }}</h2>
        <span class="mt-2 block h-1 w-10 rounded-full bg-amber-400" aria-hidden="true"></span>
    </div>
    <div class="mt-5 flex flex-wrap gap-2.5">
        @foreach(\App\Models\Madrasah::TYPES as $key => $label)
            <a href="{{ route('madrasahs.index', ['type' => $key]) }}" class="chip px-5 py-2.5">{{ __('ui.types.'.$key) }}</a>
        @endforeach
    </div>
</section>

{{-- Popular districts: an index list (name + real count), not a chip
     cloud — three columns, dividers between rows. --}}
<section class="mt-12">
    <div>
        <h2 class="section-title text-[1.4rem]">{{ __('ui.home.popular_districts') }}</h2>
        <span class="mt-2 block h-1 w-10 rounded-full bg-amber-400" aria-hidden="true"></span>
    </div>
    <div class="card mt-5 divide-y divide-stone-100">
        <div class="grid sm:grid-cols-2 lg:grid-cols-3">
            @foreach($topDistricts as $district)
                <a href="{{ route('districts.show', $district->slug) }}" class="group flex items-center justify-between gap-2 px-5 py-3.5 transition hover:bg-emerald-50/60">
                    <span class="font-semibold text-emerald-950">{{ $district->madrasahsLabel() }}</span>
                    <span class="flex shrink-0 items-center gap-1.5 text-sm text-stone-500">@if($district->madrasahs_count > 0)<span>({{ \App\Support\Numbers::format($district->madrasahs_count) }})</span>@endif<span class="text-emerald-700 transition-transform group-hover:translate-x-0.5" aria-hidden="true">→</span></span>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="mt-12">
    <div>
        <h2 class="section-title text-[1.4rem]">{{ __('ui.home.city_madrasahs') }}</h2>
        <span class="mt-2 block h-1 w-10 rounded-full bg-amber-400" aria-hidden="true"></span>
    </div>
    <div class="mt-5 flex flex-wrap gap-2.5">
        @foreach($cities as $city)
            <a href="{{ route('cities.show', $city->slug) }}" class="chip px-5 py-2.5">{{ $city->madrasahsLabel() }}</a>
        @endforeach
    </div>
</section>

{{-- All districts: grouped by division, like a directory index.
     Every district link keeps its SEO URL. --}}
<section class="mt-12">
    <div>
        <h2 class="section-title text-[1.4rem]">{{ __('ui.home.all_districts_browse') }}</h2>
        <span class="mt-2 block h-1 w-10 rounded-full bg-amber-400" aria-hidden="true"></span>
    </div>
    <div class="card mt-5 divide-y divide-stone-100 px-5 py-1 sm:px-6">
        @foreach($divisions as $division)
            @php($divisionDistricts = $districts->where('division_id', $division->id))
            @if($divisionDistricts->isNotEmpty())
            <div class="py-5" data-reveal>
                <h3 class="eyebrow">{{ $division->displayName() }}</h3>
                <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2.5 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($divisionDistricts as $district)
                    <li>
                        <a href="{{ route('districts.show', $district->slug) }}" class="text-[15px] font-semibold text-emerald-900 underline-offset-4 hover:text-emerald-700 hover:underline">{{ $district->displayName() }} <span class="font-normal text-stone-600">({{ \App\Support\Numbers::format($district->madrasahs_count) }})</span></a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        @endforeach
    </div>
</section>
@endsection
