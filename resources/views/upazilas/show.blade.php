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
        'name' => $upazila->name_bn . ' উপজেলা, ' . $upazila->district->name_bn . ' জেলা',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
    ['name' => $upazila->district->genitiveName() . ' মাদ্রাসা', 'url' => url('/jela/' . $upazila->district->slug)],
    ['name' => $upazila->genitiveName() . ' মাদ্রাসা', 'url' => url('/upazila/' . $upazila->slug)],
]])
@endpush

@section('content')
<a href="{{ route('districts.show', $upazila->district->slug) }}" class="text-sm text-emerald-800 underline">← {{ $upazila->district->name_bn }} জেলার মাদ্রাসা</a>

<h1 class="mt-3 text-2xl font-bold text-emerald-950">{{ $upazila->genitiveName() }} মাদ্রাসা</h1>
<p class="mt-1 text-sm text-stone-500">{{ $upazila->district->name_bn }} জেলা · {{ $upazila->district->division->name_bn }} বিভাগ · {{ $madrasahs->total() }}টি যাচাই করা মাদ্রাসা</p>

@if($madrasahs->total() > 0)
    <p class="mt-4 leading-relaxed">{{ $upazila->genitiveName() }} যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ।</p>
@else
    <p class="mt-4 leading-relaxed">{{ $upazila->genitiveName() }} মাদ্রাসা এখনো যাচাই করে যোগ করা হয়নি। নতুন মাদ্রাসা যাচাই করে যোগ করা হলে এই পাতায় দেখা যাবে।</p>
@endif

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">এই উপজেলায় এখনো কোনো মাদ্রাসা যোগ হয়নি</p>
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

@if($otherUpazilas->isNotEmpty())
    <section class="mt-10">
        <h2 class="text-lg font-bold text-emerald-950">{{ $upazila->district->name_bn }} জেলার অন্যান্য উপজেলা</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($otherUpazilas as $other)
                <a href="{{ route('upazilas.show', $other->slug) }}"
                   class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $other->genitiveName() }} মাদ্রাসা@if($other->madrasahs_count > 0) ({{ $other->madrasahs_count }}টি)@endif</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
