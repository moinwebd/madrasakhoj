@extends('layouts.app')

@section('title', 'মাদ্রাসাখোঁজ — বাংলাদেশের মাদ্রাসা এক জায়গায়')
@section('meta_description', 'বাংলাদেশের সব মাদ্রাসার যাচাই করা তথ্য এক জায়গায় — নাম, ঠিকানা, ফোন, ধরন, স্তর ও ভর্তির তথ্য খুঁজুন। জেলা, উপজেলা ও শহর দিয়ে খুঁজুন।')
@section('canonical', url('/'))
@section('og_url', url('/'))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'মাদ্রাসাখোঁজ',
    'alternateName' => 'MadrasaKhoj',
    'url' => url('/'),
    'inLanguage' => 'bn',
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => url('/madrasahs').'?q={search_term_string}',
        'query-input' => 'required name=search_term_string',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@endpush

@section('content')
<section class="rounded-2xl bg-emerald-900 px-5 py-10 text-center text-white sm:px-10">
    <h1 class="text-3xl font-bold leading-snug sm:text-4xl">আপনার এলাকার মাদ্রাসা খুঁজুন</h1>
    <p class="mt-2 text-emerald-100">যাচাই করা তথ্য — নাম, ঠিকানা, ফোন, ধরন ও ভর্তির তথ্য এক জায়গায়।</p>

    <form action="{{ route('madrasahs.index') }}" method="GET" class="mx-auto mt-6 flex max-w-2xl flex-col gap-2 sm:flex-row">
        <input type="text" name="q" placeholder="মাদ্রাসার নাম লিখুন…" class="min-w-0 flex-1 rounded-lg px-4 py-3 text-stone-900" aria-label="মাদ্রাসার নাম">
        <select name="district" class="rounded-lg px-4 py-3 text-stone-900" aria-label="জেলা">
            <option value="">সব জেলা</option>
            @foreach($districts as $district)
                <option value="{{ $district->slug }}">{{ $district->name_bn }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-amber-400 px-6 py-3 font-bold text-emerald-950">খুঁজুন</button>
    </form>

    <p class="mt-4 text-sm text-emerald-200">এখন ডিরেক্টরিতে <strong class="text-white">{{ $totalMadrasahs }}টি</strong> যাচাই করা মাদ্রাসা আছে</p>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">বিভাগ দিয়ে খুঁজুন</h2>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach($divisions as $division)
            <a href="{{ route('madrasahs.index', ['division' => $division->slug]) }}"
               class="rounded-xl border border-emerald-100 bg-white px-4 py-4 hover:border-emerald-400">
                <span class="block text-lg font-bold text-emerald-900">{{ $division->name_bn }}</span>
                <span class="text-sm text-stone-500">{{ $division->madrasahs_count }}টি মাদ্রাসা</span>
            </a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">ধরন দিয়ে খুঁজুন</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach(\App\Models\Madrasah::TYPES as $key => $label)
            <a href="{{ route('madrasahs.index', ['type' => $key]) }}"
               class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-emerald-900 shadow-sm ring-1 ring-emerald-100 hover:ring-emerald-400">{{ $label }}</a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">জনপ্রিয় জেলার মাদ্রাসা</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($topDistricts as $district)
            <a href="{{ route('districts.show', $district->slug) }}"
               class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-emerald-900 shadow-sm ring-1 ring-emerald-100 hover:ring-emerald-400">{{ $district->genitiveName() }} মাদ্রাসা@if($district->madrasahs_count > 0) ({{ $district->madrasahs_count }}টি)@endif</a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">শহরের মাদ্রাসা</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($cities as $city)
            <a href="{{ route('cities.show', $city->slug) }}"
               class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $city->name_bn }} শহরের মাদ্রাসা</a>
        @endforeach
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">সব জেলা দিয়ে খুঁজুন</h2>
    <div class="mt-3 flex flex-wrap gap-2">
        @foreach($districts as $district)
            <a href="{{ route('districts.show', $district->slug) }}"
               class="rounded-lg bg-white px-3 py-2 text-sm text-stone-700 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">{{ $district->name_bn }}</a>
        @endforeach
    </div>
</section>
@endsection
