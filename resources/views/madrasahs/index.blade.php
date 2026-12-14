@extends('layouts.app')

{{-- Filtered listings get a specific title/meta; the unfiltered list
     keeps the generic one. --}}
@php
    $filterDistrict = request('district') ? $districts->firstWhere('slug', request('district')) : null;
    $filterTypeKey = request('type') && isset($types[request('type')]) ? request('type') : null;
    $filterDivision = request('division') ? $divisions->firstWhere('slug', request('division')) : null;
    $filterUpazila = $selectedUpazila ?? null;
    $listTitle = __('ui.seo.listing_title');
    $listDesc = __('ui.seo.listing_desc');
    if ($filterUpazila) {
        $listTitle = $filterUpazila->madrasahsLabel() . ' | MadrasaKhoj';
        $listDesc = __('ui.seo.list_desc_place', ['label' => $filterUpazila->madrasahsLabel()]);
    } elseif ($filterDistrict) {
        $listTitle = $filterDistrict->madrasahsLabel() . ' | MadrasaKhoj';
        $listDesc = __('ui.seo.list_desc_place', ['label' => $filterDistrict->madrasahsLabel()]);
    } elseif ($filterTypeKey) {
        $listTitle = __('ui.seo.type_madrasahs', ['type' => __('ui.types.'.$filterTypeKey)]) . ' | MadrasaKhoj';
        $listDesc = __('ui.seo.list_desc_type', ['type' => __('ui.types.'.$filterTypeKey)]);
    } elseif ($filterDivision) {
        $listTitle = $filterDivision->madrasahsLabel() . ' | MadrasaKhoj';
        $listDesc = __('ui.seo.list_desc_division', ['place' => $filterDivision->displayName()]);
    }
    // Breadcrumb: Home > Listing, plus the active filter as a third crumb.
    $breadcrumbItems = [
        ['name' => __('ui.site_name'), 'url' => url('/')],
        ['name' => __('ui.listing.heading'), 'url' => url('/madrasahs')],
    ];
    if ($filterUpazila) {
        $breadcrumbItems[] = ['name' => $filterUpazila->madrasahsLabel(), 'url' => url()->full()];
    } elseif ($filterDistrict) {
        $breadcrumbItems[] = ['name' => $filterDistrict->madrasahsLabel(), 'url' => url()->full()];
    } elseif ($filterTypeKey) {
        $breadcrumbItems[] = ['name' => __('ui.seo.type_madrasahs', ['type' => __('ui.types.'.$filterTypeKey)]), 'url' => url()->full()];
    } elseif ($filterDivision) {
        $breadcrumbItems[] = ['name' => $filterDivision->madrasahsLabel(), 'url' => url()->full()];
    }
@endphp
@push('head')
@include('partials.breadcrumb-jsonld', ['items' => $breadcrumbItems])
@endpush
@section('title', $listTitle)
@section('meta_description', $listDesc)
@section('canonical', url('/madrasahs'))
@section('og_url', url('/madrasahs'))
@section('content')
<div class="flex flex-wrap items-baseline justify-between gap-2">
    <h1 class="text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ __('ui.listing.heading') }}</h1>
    <p class="text-sm text-stone-500">{{ trans_choice('ui.counts.found_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>
</div>

<form action="{{ route('madrasahs.index') }}" method="GET" class="card mt-5 p-4 sm:p-5" role="search">
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <label class="relative block sm:col-span-2">
            <span class="sr-only">{{ __('ui.listing.search_placeholder') }}</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-emerald-700" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('ui.listing.search_placeholder') }}" class="field pl-11">
        </label>
        <select id="filter-division" name="division" class="field" aria-label="{{ __('ui.listing.all_divisions') }}">
            <option value="">{{ __('ui.listing.all_divisions') }}</option>
            @foreach($divisions as $division)
                <option value="{{ $division->slug }}" @selected(request('division') === $division->slug)>{{ $division->displayName() }}</option>
            @endforeach
        </select>
        <select id="filter-district" name="district" class="field" data-cascade-parent="filter-division" aria-label="{{ __('ui.listing.all_districts') }}">
            <option value="">{{ __('ui.listing.all_districts') }}</option>
            @foreach($districts as $district)
                <option value="{{ $district->slug }}" data-parent="{{ $divisionSlugs[$district->division_id] }}" @selected(request('district') === $district->slug)>{{ $district->displayName() }}</option>
            @endforeach
        </select>
    </div>

    {{-- Advanced filters: always visible on md+, collapsible on mobile. --}}
    <div class="filter-more mt-2 gap-2 sm:grid-cols-2 lg:grid-cols-4" data-filter-more>
        <select name="type" class="field" aria-label="{{ __('ui.listing.all_types') }}">
            <option value="">{{ __('ui.listing.all_types') }}</option>
            @foreach($types as $key => $label)
                <option value="{{ $key }}" @selected(request('type') === $key)>{{ __('ui.types.'.$key) }}</option>
            @endforeach
        </select>
        {{-- Upazila: all 503 render with data-parent (district slug);
            the cascade JS shows only the chosen district's, so the
            list also works when the district changes without a
            reload. The server still ignores a mismatched upazila. --}}
        <select id="filter-upazila" name="upazila" class="field" data-cascade-parent="filter-district" aria-label="{{ $selectedDistrict ? __('ui.listing.all_upazilas', ['district' => $selectedDistrict->displayName()]) : __('ui.listing.upazila_pick_district') }}">
            <option value="">{{ $selectedDistrict ? __('ui.listing.all_upazilas', ['district' => $selectedDistrict->displayName()]) : __('ui.listing.upazila_pick_district') }}</option>
            @foreach($upazilas as $upazila)
                <option value="{{ $upazila->slug }}" data-parent="{{ $districtSlugs[$upazila->district_id] }}" @selected(request('upazila') === $upazila->slug)>{{ $upazila->displayName() }}</option>
            @endforeach
        </select>
        {{-- Union: always visible; populated on demand once an
            upazila is chosen (server-rendered on reload, cascade
            fetch on change). --}}
        <select id="filter-union" name="union" class="field"
                data-cascade-parent="filter-upazila"
                data-cascade-url="{{ url('/locations/unions') }}?upazila="
                data-value-key="slug"
                data-selected="{{ request('union') }}"
                aria-label="{{ $selectedUpazila ? __('ui.listing.all_unions', ['upazila' => $selectedUpazila->displayName()]) : __('ui.submit.union_pick_upazila') }}">
            <option value="">{{ $selectedUpazila ? __('ui.listing.all_unions', ['upazila' => $selectedUpazila->displayName()]) : __('ui.submit.union_pick_upazila') }}</option>
            @foreach($unions as $union)
                <option value="{{ $union->slug }}" @selected(request('union') === $union->slug)>{{ $union->displayName() }}</option>
            @endforeach
        </select>
        <select name="board" class="field" aria-label="{{ __('ui.listing.all_boards') }}">
            <option value="">{{ __('ui.listing.all_boards') }}</option>
            @foreach($boards as $board)
                <option value="{{ $board }}" @selected(request('board') === $board)>{{ $board }}</option>
            @endforeach
        </select>
        <select name="gender" class="field" aria-label="{{ __('ui.listing.gender_all') }}">
            <option value="">{{ __('ui.listing.gender_all') }}</option>
            @foreach($genders as $key => $label)
                <option value="{{ $key }}" @selected(request('gender') === $key)>{{ __('ui.genders.'.$key) }}</option>
            @endforeach
        </select>
        <select name="level" class="field" aria-label="{{ __('ui.listing.all_levels') }}">
            <option value="">{{ __('ui.listing.all_levels') }}</option>
            @foreach($levels as $key => $label)
                <option value="{{ $key }}" @selected(request('level') === $key)>{{ __('ui.levels.'.$key) }}</option>
            @endforeach
        </select>
        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-stone-300 bg-white px-3.5 text-sm font-semibold">
            <input type="checkbox" name="residential" value="1" @checked(request()->boolean('residential')) class="h-4 w-4 accent-emerald-800"> {{ __('ui.listing.residential') }}
        </label>
        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-stone-300 bg-white px-3.5 text-sm font-semibold">
            <input type="checkbox" name="admission_open" value="1" @checked(request()->boolean('admission_open')) class="h-4 w-4 accent-emerald-800"> {{ __('ui.listing.admission_open') }}
        </label>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <button type="submit" class="btn-primary">{{ __('ui.listing.filter') }}</button>
        <a href="{{ route('madrasahs.index') }}" class="btn-outline btn-sm">{{ __('ui.listing.show_all') }}</a>
        <button type="button" data-filter-toggle aria-expanded="false" class="btn-outline btn-sm md:hidden">
            {{ __('ui.listing.more_filters') }}
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-4 w-4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    </div>
</form>

{{-- Premium top slots (paid placements matching these filters, max
     3) — above the results and the map. --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.listing_heading')])

{{-- Map of this page of results — only madrasahs with verified
     coordinates get a pin. --}}
@if(! empty($mapMarkers))
    <div class="mt-8">@include('partials.map', ['markers' => $mapMarkers, 'height' => 'h-80', 'id' => 'map-listing'])</div>
@endif

@if($madrasahs->isEmpty())
    <div class="card mt-8 p-8 text-center">
        <p class="text-lg font-semibold text-emerald-950">{{ __('ui.listing.empty_title') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.listing.empty_hint') }}</p>
    </div>
@else
    {{-- Comparison (Phase 3): tick 2 or 3 madrasahs, then compare side by
         side. The checkboxes belong to the compare form below via the
         `form` attribute, so each card can also hold its own favorite
         form (nested forms are invalid HTML). --}}
    <p class="mt-8 text-sm text-stone-600">{{ __('ui.listing.compare_hint') }}</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            @include('partials.madrasah-card', ['madrasah' => $madrasah, 'variant' => 'listing', 'favoriteIds' => $favoriteIds])
        @endforeach
    </div>
    <form id="compare-form" action="{{ route('madrasahs.compare') }}" method="GET" class="mt-5">
        <button type="submit" class="btn-primary">{{ __('ui.listing.compare') }}</button>
    </form>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @include('partials.results-range', ['paginator' => $madrasahs])
        <div>{{ $madrasahs->links() }}</div>
    </div>
@endif
@endsection
