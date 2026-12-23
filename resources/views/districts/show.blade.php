@extends('layouts.app')

@section('title', $district->seoTitle())
@section('meta_description', $district->seoDescription($madrasahs->total()))
@section('canonical', url('/jela/' . $district->slug))
@section('og_url', url('/jela/' . $district->slug))
@section('og_title', $district->seoTitle())
@section('og_description', $district->seoDescription($madrasahs->total()))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $district->seoTitle(),
    'description' => $district->seoDescription($madrasahs->total()),
    'url' => url('/jela/' . $district->slug),
    'about' => [
        '@type' => 'Place',
        'name' => $district->displayName() . ' ' . __('ui.location.district_suffix'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => $district->madrasahsLabel(), 'url' => url('/jela/' . $district->slug)],
]])
@endpush

@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ $district->madrasahsLabel() }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ $district->division->displayName() }} {{ __('ui.location.division_suffix') }} · {{ trans_choice('ui.counts.verified_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>

@if($stats['total'] > 0)
    <p class="mt-4 leading-relaxed">{{ __('ui.location.district_intro', ['place' => $district->madrasahsLabel()]) }}
        {{ __('ui.location.district_stats', ['district' => $district->displayName(), 'total' => \App\Support\Numbers::format($stats['total'])]) }}@if($stats['girls'] > 0) — {{ __('ui.location.district_stats_girls', ['count' => \App\Support\Numbers::format($stats['girls'])]) }}@endif @if($stats['admission_open'] > 0), {{ __('ui.location.district_stats_admission', ['count' => \App\Support\Numbers::format($stats['admission_open'])]) }}@endif {{ app()->getLocale() === 'en' ? '.' : '।' }}</p>

    @if($stats['by_type']->isNotEmpty() || $stats['by_board']->isNotEmpty() || $stats['girls'] > 0)
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($stats['by_type'] as $type => $count)
                <a href="{{ route('madrasahs.index', ['district' => $district->slug, 'type' => $type]) }}" class="chip">{{ __('ui.types.' . $type) }} ({{ \App\Support\Numbers::format($count) }})</a>
            @endforeach
            @if($stats['girls'] > 0)
                <a href="{{ route('mohila.district', $district->slug) }}" class="chip">{{ __('ui.location.district_mohila_link', ['district' => $district->displayName()]) }} ({{ \App\Support\Numbers::format($stats['girls']) }})</a>
            @endif
            @foreach($stats['by_board'] as $board => $count)
                @if(\App\Models\Madrasah::boardSlug($board))
                    <a href="{{ route('boards.show', \App\Models\Madrasah::boardSlug($board)) }}" class="chip">{{ $board }} ({{ \App\Support\Numbers::format($count) }})</a>
                @endif
            @endforeach
        </div>
    @endif
@else
    <p class="mt-4 leading-relaxed">{{ __('ui.location.district_empty_intro', ['place' => $district->madrasahsLabel()]) }}</p>
@endif

{{-- Premium top slots for this district (paid, max 3). --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.district_heading')])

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

@if($upazilas->isNotEmpty())
    <section class="mt-10">
        <h2 class="section-title">{{ __('ui.location.upazilas_in_district', ['district' => $district->displayName()]) }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($upazilas as $upazila)
                <a href="{{ route('upazilas.show', $upazila->slug) }}"
                   class="chip">{{ $upazila->displayName() }}@if($upazila->madrasahs_count > 0) ({{ \App\Support\Numbers::format($upazila->madrasahs_count) }})@endif</a>
            @endforeach
        </div>
    </section>
@endif

@if($nearbyDistricts->isNotEmpty())
    <section class="mt-10">
        <h2 class="section-title">{{ __('ui.location.nearby_districts') }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($nearbyDistricts as $nearby)
                <a href="{{ route('districts.show', $nearby->slug) }}"
                   class="chip">{{ $nearby->madrasahsLabel() }}</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
