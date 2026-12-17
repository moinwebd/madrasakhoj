@extends('layouts.app')

@section('title', $district->displayName() . ' জেলার এবতেদায়ী মাদ্রাসার তালিকা | ' . __('ui.site_name'))
@section('meta_description', __('ui.location.ebtedayee_district_intro', ['district' => $district->displayName()]))
@section('canonical', url('/ebtedayee/' . $district->slug))
@section('og_url', url('/ebtedayee/' . $district->slug))
@section('og_title', $district->displayName() . ' জেলার এবতেদায়ী মাদ্রাসার তালিকা')
@section('og_description', __('ui.location.ebtedayee_district_intro', ['district' => $district->displayName()]))

@push('head')
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => 'এবতেদায়ী মাদ্রাসা', 'url' => url('/ebtedayee')],
    ['name' => $district->displayName(), 'url' => url('/ebtedayee/' . $district->slug)],
]])
@endpush

@section('content')
<a href="{{ route('ebtedayee.index') }}" class="text-sm text-emerald-800 underline">সব এবতেদায়ী মাদ্রাসা</a>

<h1 class="mt-3 text-2xl font-semibold text-emerald-950">{{ $district->displayName() }} জেলার এবতেদায়ী মাদ্রাসা</h1>
<p class="mt-1 text-sm text-stone-500">{{ $district->division->displayName() }} {{ __('ui.location.division_suffix') }} · {{ trans_choice('ui.counts.verified_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>
<p class="mt-4 leading-relaxed">{{ __('ui.location.ebtedayee_district_intro', ['district' => $district->displayName()]) }}</p>

@if($madrasahs->isEmpty())
    <div class="card mt-6 p-8 text-center">
        <p class="text-lg font-semibold">{{ __('ui.location.empty_district') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.location.empty_hint') }}</p>
    </div>
@else
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            @include('partials.madrasah-card', ['madrasah' => $madrasah, 'variant' => 'link'])
        @endforeach
    </div>
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @include('partials.results-range', ['paginator' => $madrasahs])
        <div>{{ $madrasahs->links() }}</div>
    </div>
@endif

@if($otherDistricts->isNotEmpty())
    <section class="mt-10">
        <h2 class="section-title">{{ __('ui.location.ebtedayee_by_district') }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($otherDistricts as $other)
                <a href="{{ route('ebtedayee.district', $other->slug) }}" class="chip">{{ $other->displayName() }} ({{ \App\Support\Numbers::format($other->madrasahs_count) }})</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
