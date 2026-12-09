@extends('layouts.app')

@section('title', $city->seoTitle())
@section('meta_description', $city->seoDescription($madrasahs->total()))
@section('canonical', url('/shohor/' . $city->slug))
@section('og_url', url('/shohor/' . $city->slug))
@section('og_title', $city->seoTitle())
@section('og_description', $city->seoDescription($madrasahs->total()))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $city->seoTitle(),
    'description' => $city->seoDescription($madrasahs->total()),
    'url' => url('/shohor/' . $city->slug),
    'about' => [
        '@type' => 'Place',
        'name' => $city->displayName() . ' ' . __('ui.location.city_suffix'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => $city->district->madrasahsLabel(), 'url' => url('/jela/' . $city->district->slug)],
    ['name' => $city->madrasahsLabel(), 'url' => url('/shohor/' . $city->slug)],
]])
@endpush

@section('content')
<a href="{{ route('districts.show', $city->district->slug) }}" class="text-sm text-emerald-800 underline">{{ __('ui.location.back_to_district', ['district' => $city->district->displayName()]) }}</a>

<h1 class="mt-3 text-2xl font-bold text-emerald-950">{{ $city->madrasahsLabel() }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ $city->district->division->displayName() }} {{ __('ui.location.division_suffix') }} · {{ trans_choice('ui.counts.verified_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>

<p class="mt-4 leading-relaxed">{{ __('ui.location.city_intro', ['place' => $city->displayName()]) }}</p>

{{-- Premium top slots for this city (paid, max 3). --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.district_heading')])

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">{{ __('ui.location.empty_city') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.location.empty_hint') }}</p>
    </div>
@else
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="block rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $madrasah->typeLabel() }}</span>
                <h2 class="mt-3 text-lg font-bold leading-snug text-emerald-950">{{ $madrasah->displayName() }}</h2>
                @if($madrasah->secondaryName())
                    <p class="text-sm text-stone-500">{{ $madrasah->secondaryName() }}</p>
                @endif
                @if($madrasah->address)
                    <p class="mt-2 text-sm text-stone-600">{{ $madrasah->address }}</p>
                @endif
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $madrasahs->links() }}</div>
@endif

@if($otherCities->isNotEmpty())
    <section class="mt-10">
        <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.location.other_cities') }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($otherCities as $other)
                <a href="{{ route('cities.show', $other->slug) }}"
                   class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $other->madrasahsLabel() }}</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
