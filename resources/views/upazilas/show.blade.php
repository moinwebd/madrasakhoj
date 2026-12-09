@extends('layouts.app')

@section('title', $upazila->seoTitle())
@section('meta_description', $upazila->seoDescription($madrasahs->total()))
@section('canonical', url('/upazila/' . $upazila->slug))
@section('og_url', url('/upazila/' . $upazila->slug))
@section('og_title', $upazila->seoTitle())
@section('og_description', $upazila->seoDescription($madrasahs->total()))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $upazila->seoTitle(),
    'description' => $upazila->seoDescription($madrasahs->total()),
    'url' => url('/upazila/' . $upazila->slug),
    'about' => [
        '@type' => 'Place',
        'name' => $upazila->displayName() . ' ' . __('ui.location.upazila_suffix') . ', ' . $upazila->district->displayName() . ' ' . __('ui.location.district_suffix'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => $upazila->district->madrasahsLabel(), 'url' => url('/jela/' . $upazila->district->slug)],
    ['name' => $upazila->madrasahsLabel(), 'url' => url('/upazila/' . $upazila->slug)],
]])
@endpush

@section('content')
<a href="{{ route('districts.show', $upazila->district->slug) }}" class="text-sm text-emerald-800 underline">{{ __('ui.location.back_to_district', ['district' => $upazila->district->displayName()]) }}</a>

<h1 class="mt-3 text-2xl font-bold text-emerald-950">{{ $upazila->madrasahsLabel() }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ $upazila->district->displayName() }} {{ __('ui.location.district_suffix') }} · {{ $upazila->district->division->displayName() }} {{ __('ui.location.division_suffix') }} · {{ trans_choice('ui.counts.verified_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>

@if($madrasahs->total() > 0)
    <p class="mt-4 leading-relaxed">{{ __('ui.location.upazila_intro', ['place' => $upazila->madrasahsLabel()]) }}</p>
@else
    <p class="mt-4 leading-relaxed">{{ __('ui.location.district_empty_intro', ['place' => $upazila->madrasahsLabel()]) }}</p>
@endif

{{-- Premium top slots for this upazila (paid, max 3). --}}
@include('partials.premium-section', ['premiumMadrasahs' => $premiumMadrasahs, 'heading' => __('ui.premium.district_heading')])

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">{{ __('ui.location.empty_upazila') }}</p>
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

@if($otherUpazilas->isNotEmpty())
    <section class="mt-10">
        <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.location.other_upazilas', ['district' => $upazila->district->displayName()]) }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($otherUpazilas as $other)
                <a href="{{ route('upazilas.show', $other->slug) }}"
                   class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $other->madrasahsLabel() }}@if($other->madrasahs_count > 0) ({{ \App\Support\Numbers::format($other->madrasahs_count) }})@endif</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
