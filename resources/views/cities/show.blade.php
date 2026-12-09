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
        'name' => $city->name_bn . ' শহর',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
    ['name' => $city->district->genitiveName() . ' মাদ্রাসা', 'url' => url('/jela/' . $city->district->slug)],
    ['name' => $city->name_bn . ' শহরের মাদ্রাসা', 'url' => url('/shohor/' . $city->slug)],
]])
@endpush

@section('content')
<a href="{{ route('districts.show', $city->district->slug) }}" class="text-sm text-emerald-800 underline">← {{ $city->district->name_bn }} জেলার মাদ্রাসা</a>

<h1 class="mt-3 text-2xl font-bold text-emerald-950">{{ $city->name_bn }} শহরের মাদ্রাসা</h1>
<p class="mt-1 text-sm text-stone-500">{{ $city->district->division->name_bn }} বিভাগ · {{ $madrasahs->total() }}টি যাচাই করা মাদ্রাসা</p>

<p class="mt-4 leading-relaxed">{{ $city->name_bn }} শহর ও আশেপাশের এলাকার যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ।</p>

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">এই শহরে এখনো কোনো মাদ্রাসা যোগ হয়নি</p>
        <p class="mt-1 text-sm text-stone-500">নতুন মাদ্রাসা যাচাই করে যোগ করা হলে এখানে দেখা যাবে।</p>
    </div>
@else
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="block rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $madrasah->typeLabel() }}</span>
                <h2 class="mt-3 text-lg font-bold leading-snug text-emerald-950">{{ $madrasah->name_bn ?? $madrasah->name }}</h2>
                <p class="text-sm text-stone-500">{{ $madrasah->name }}</p>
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
        <h2 class="text-lg font-bold text-emerald-950">অন্যান্য শহরের মাদ্রাসা</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($otherCities as $other)
                <a href="{{ route('cities.show', $other->slug) }}"
                   class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $other->name_bn }} শহরের মাদ্রাসা</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
