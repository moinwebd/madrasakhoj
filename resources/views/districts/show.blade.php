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
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $district->seoTitle(),
    'description' => $district->seoDescription($madrasahs->total()),
    'url' => url('/jela/' . $district->slug),
    'about' => [
        '@type' => 'Place',
        'name' => $district->name_bn . ' জেলা',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
    ['name' => $district->genitiveName() . ' মাদ্রাসা', 'url' => url('/jela/' . $district->slug)],
]])
@endpush

@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ $district->genitiveName() }} মাদ্রাসা</h1>
<p class="mt-1 text-sm text-stone-500">{{ $district->division->name_bn }} বিভাগ · {{ $madrasahs->total() }}টি যাচাই করা মাদ্রাসা</p>

@if($madrasahs->total() > 0)
    <p class="mt-4 leading-relaxed">{{ $district->genitiveName() }} যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ। নিচের মাদ্রাসাগুলোর তথ্য উৎসসহ যাচাই করা হয়েছে; যাচাই হয়নি এমন তথ্য খালি রাখা হয়েছে।</p>
@else
    <p class="mt-4 leading-relaxed">{{ $district->genitiveName() }} মাদ্রাসা এখনো যাচাই করে যোগ করা হয়নি। নতুন মাদ্রাসা যাচাই করে যোগ করা হলে এই পাতায় দেখা যাবে।</p>
@endif

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">এই জেলায় এখনো কোনো মাদ্রাসা যোগ হয়নি</p>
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

@if($upazilas->isNotEmpty())
    <section class="mt-10">
        <h2 class="text-lg font-bold text-emerald-950">{{ $district->name_bn }} জেলার উপজেলার মাদ্রাসা</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($upazilas as $upazila)
                <a href="{{ route('upazilas.show', $upazila->slug) }}"
                   class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $upazila->name_bn }}@if($upazila->madrasahs_count > 0) ({{ $upazila->madrasahs_count }}টি)@endif</a>
            @endforeach
        </div>
    </section>
@endif

@if($nearbyDistricts->isNotEmpty())
    <section class="mt-10">
        <h2 class="text-lg font-bold text-emerald-950">পাশের জেলার মাদ্রাসা</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($nearbyDistricts as $nearby)
                <a href="{{ route('districts.show', $nearby->slug) }}"
                   class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $nearby->genitiveName() }} মাদ্রাসা</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
