@extends('layouts.app')

@section('title', $union->seoTitle())
@section('meta_description', $union->seoDescription($madrasahs->total()))
@section('canonical', url('/union/' . $union->slug))
@section('og_url', url('/union/' . $union->slug))
@section('og_title', $union->seoTitle())
@section('og_description', $union->seoDescription($madrasahs->total()))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $union->seoTitle(),
    'description' => $union->seoDescription($madrasahs->total()),
    'url' => url('/union/' . $union->slug),
    'about' => [
        '@type' => 'Place',
        'name' => $union->displayName() . ' ' . __('ui.location.union_suffix') . ', ' . $union->upazila->displayName() . ' ' . __('ui.location.upazila_suffix') . ', ' . $union->upazila->district->displayName() . ' ' . __('ui.location.district_suffix'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => $union->upazila->district->madrasahsLabel(), 'url' => url('/jela/' . $union->upazila->district->slug)],
    ['name' => $union->upazila->madrasahsLabel(), 'url' => url('/upazila/' . $union->upazila->slug)],
    ['name' => $union->madrasahsLabel(), 'url' => url('/union/' . $union->slug)],
]])
@endpush

@section('content')
<a href="{{ route('upazilas.show', $union->upazila->slug) }}" class="text-sm text-emerald-800 underline">{{ __('ui.location.back_to_upazila', ['upazila' => $union->upazila->displayName()]) }}</a>

<h1 class="mt-3 text-2xl font-semibold text-emerald-950">{{ $union->madrasahsLabel() }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ $union->displayName() }} {{ __('ui.location.union_suffix') }} · {{ $union->upazila->displayName() }} {{ __('ui.location.upazila_suffix') }} · {{ $union->upazila->district->displayName() }} {{ __('ui.location.district_suffix') }} · {{ trans_choice('ui.counts.verified_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>

@if($madrasahs->total() > 0)
    <p class="mt-4 leading-relaxed">{{ __('ui.location.union_intro', ['place' => $union->madrasahsLabel()]) }}</p>
@else
    <p class="mt-4 leading-relaxed">{{ __('ui.location.district_empty_intro', ['place' => $union->madrasahsLabel()]) }}</p>
@endif

@if($madrasahs->isEmpty())
    <div class="card mt-6 p-8 text-center">
        <p class="text-lg font-semibold">{{ __('ui.location.empty_union') }}</p>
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

@if($otherUnions->isNotEmpty())
    <section class="mt-10">
        <h2 class="section-title">{{ __('ui.location.other_unions', ['upazila' => $union->upazila->displayName()]) }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($otherUnions as $other)
                <a href="{{ route('unions.show', $other->slug) }}"
                   class="chip">{{ $other->madrasahsLabel() }}@if($other->madrasahs_count > 0) ({{ \App\Support\Numbers::format($other->madrasahs_count) }})@endif</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
