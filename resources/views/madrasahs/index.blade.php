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
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.listing.heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ trans_choice('ui.counts.found_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>

<form action="{{ route('madrasahs.index') }}" method="GET" class="mt-4 grid gap-2 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100 sm:grid-cols-3 lg:grid-cols-4">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('ui.listing.search_placeholder') }}" class="rounded-lg border px-3 py-2">
    <select name="division" class="rounded-lg border px-3 py-2">
        <option value="">{{ __('ui.listing.all_divisions') }}</option>
        @foreach($divisions as $division)
            <option value="{{ $division->slug }}" @selected(request('division') === $division->slug)>{{ $division->displayName() }}</option>
        @endforeach
    </select>
    <select name="district" class="rounded-lg border px-3 py-2">
        <option value="">{{ __('ui.listing.all_districts') }}</option>
        @foreach($districts as $district)
            <option value="{{ $district->slug }}" @selected(request('district') === $district->slug)>{{ $district->displayName() }}</option>
        @endforeach
    </select>
    @if($selectedDistrict)
        <select name="upazila" class="rounded-lg border px-3 py-2">
            <option value="">{{ __('ui.listing.all_upazilas', ['district' => $selectedDistrict->displayName()]) }}</option>
            @foreach($upazilas as $upazila)
                <option value="{{ $upazila->slug }}" @selected(request('upazila') === $upazila->slug)>{{ $upazila->displayName() }}</option>
            @endforeach
        </select>
    @else
        <select class="rounded-lg border bg-stone-50 px-3 py-2 text-stone-400" disabled>
            <option>{{ __('ui.listing.upazila_pick_district') }}</option>
        </select>
    @endif
    <select name="type" class="rounded-lg border px-3 py-2">
        <option value="">{{ __('ui.listing.all_types') }}</option>
        @foreach($types as $key => $label)
            <option value="{{ $key }}" @selected(request('type') === $key)>{{ __('ui.types.'.$key) }}</option>
        @endforeach
    </select>
    <select name="gender" class="rounded-lg border px-3 py-2">
        <option value="">{{ __('ui.listing.gender_all') }}</option>
        @foreach($genders as $key => $label)
            <option value="{{ $key }}" @selected(request('gender') === $key)>{{ __('ui.genders.'.$key) }}</option>
        @endforeach
    </select>
    <select name="level" class="rounded-lg border px-3 py-2">
        <option value="">{{ __('ui.listing.all_levels') }}</option>
        @foreach($levels as $key => $label)
            <option value="{{ $key }}" @selected(request('level') === $key)>{{ __('ui.levels.'.$key) }}</option>
        @endforeach
    </select>
    <label class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm">
        <input type="checkbox" name="residential" value="1" @checked(request()->boolean('residential'))> {{ __('ui.listing.residential') }}
    </label>
    <label class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm">
        <input type="checkbox" name="admission_open" value="1" @checked(request()->boolean('admission_open'))> {{ __('ui.listing.admission_open') }}
    </label>
    <div class="flex gap-2 sm:col-span-3 lg:col-span-4">
        <button type="submit" class="rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white">{{ __('ui.listing.filter') }}</button>
        <a href="{{ route('madrasahs.index') }}" class="rounded-lg px-5 py-2 text-stone-600 underline">{{ __('ui.listing.show_all') }}</a>
    </div>
</form>

{{-- Premium top slots (paid placements matching these filters, max
     3) — above the results and the map. --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.listing_heading')])

{{-- Map of this page of results — only madrasahs with verified
     coordinates get a pin. --}}
@if(! empty($mapMarkers))
    <div class="mt-6">@include('partials.map', ['markers' => $mapMarkers, 'height' => 'h-80', 'id' => 'map-listing'])</div>
@endif

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">{{ __('ui.listing.empty_title') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.listing.empty_hint') }}</p>
    </div>
@else
    {{-- Comparison (Phase 3): tick 2 or 3 madrasahs, then compare side by
         side. The checkboxes belong to the compare form below via the
         `form` attribute, so each card can also hold its own favorite
         form (nested forms are invalid HTML). --}}
    <p class="mt-6 text-sm text-stone-600">{{ __('ui.listing.compare_hint') }}</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                {{-- Cover thumbnail (one per madrasah). No image at all
                     when there is no cover — no placeholder. --}}
                @if($madrasah->coverImageUrl())
                    <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="mb-4 block">
                        @include('partials.content-image', ['src' => $madrasah->coverImageUrl(), 'alt' => __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]), 'width' => $madrasah->cover_image_width ?? 1200, 'height' => $madrasah->cover_image_height ?? 800, 'class' => 'h-44 w-full rounded-lg object-cover'])
                    </a>
                @endif
                <div class="flex items-center justify-between gap-2">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-emerald-800">
                        <input type="checkbox" name="ids[]" value="{{ $madrasah->id }}" form="compare-form"> {{ __('ui.listing.compare') }}
                    </label>
                    <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST">
                        @csrf
                        <button type="submit" class="text-sm font-bold {{ in_array($madrasah->id, $favoriteIds, true) ? 'text-amber-600' : 'text-stone-400 hover:text-amber-600' }}" title="{{ in_array($madrasah->id, $favoriteIds, true) ? __('ui.listing.remove_favorite_title') : __('ui.listing.add_favorite_title') }}">{{ in_array($madrasah->id, $favoriteIds, true) ? __('ui.listing.favorited') : __('ui.listing.add_favorite') }}</button>
                    </form>
                </div>
                <div class="mt-3">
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
            </div>
        @endforeach
    </div>
    <form id="compare-form" action="{{ route('madrasahs.compare') }}" method="GET" class="mt-4">
        <button type="submit" class="rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white">{{ __('ui.listing.compare') }}</button>
    </form>
    <div class="mt-6">{{ $madrasahs->links() }}</div>
@endif
@endsection
