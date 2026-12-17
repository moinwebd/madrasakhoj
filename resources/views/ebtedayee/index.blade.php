@extends('layouts.app')

@section('title', 'এবতেদায়ী মাদ্রাসার তালিকা — বাংলাদেশ | ' . __('ui.site_name'))
@section('meta_description', __('ui.location.ebtedayee_intro'))
@section('canonical', url('/ebtedayee'))
@section('og_url', url('/ebtedayee'))
@section('og_title', 'এবতেদায়ী মাদ্রাসার তালিকা — বাংলাদেশ')
@section('og_description', __('ui.location.ebtedayee_intro'))

@push('head')
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => 'এবতেদায়ী মাদ্রাসা', 'url' => url('/ebtedayee')],
]])
@endpush

@section('content')
<h1 class="mt-3 text-2xl font-semibold text-emerald-950">এবতেদায়ী মাদ্রাসার তালিকা</h1>
<p class="mt-1 text-sm text-stone-500">{{ trans_choice('ui.counts.verified_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>
<p class="mt-4 leading-relaxed">{{ __('ui.location.ebtedayee_intro') }}</p>

@if($districts->isNotEmpty())
    <section class="mt-6">
        <h2 class="section-title">{{ __('ui.location.ebtedayee_by_district') }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($districts as $district)
                <a href="{{ route('ebtedayee.district', $district->slug) }}" class="chip">{{ $district->displayName() }} ({{ \App\Support\Numbers::format($district->madrasahs_count) }})</a>
            @endforeach
        </div>
    </section>
@endif

<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($madrasahs as $madrasah)
        @include('partials.madrasah-card', ['madrasah' => $madrasah, 'variant' => 'link'])
    @endforeach
</div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
    @include('partials.results-range', ['paginator' => $madrasahs])
    <div>{{ $madrasahs->links() }}</div>
</div>
@endsection
