@extends('layouts.app')

{{-- Filtered listings get a specific title/meta (e.g. "কওমি মাদ্রাসা |
     MadrasaKhoj"); the unfiltered list keeps the generic one. --}}
@php
    $filterDistrict = request('district') ? $districts->firstWhere('slug', request('district')) : null;
    $filterType = request('type') && isset($types[request('type')]) ? $types[request('type')] : null;
    $filterDivision = request('division') ? $divisions->firstWhere('slug', request('division')) : null;
    $filterUpazila = $selectedUpazila ?? null;
    $listTitle = 'মাদ্রাসার তালিকা — মাদ্রাসাখোঁজ';
    $listDesc = 'বাংলাদেশের যাচাই করা মাদ্রাসার তালিকা — জেলা, উপজেলা, ধরন ও লিঙ্গ অনুযায়ী খুঁজুন, ঠিকানা ও ফোন নম্বরসহ।';
    if ($filterUpazila) {
        $listTitle = $filterUpazila->genitiveName() . ' মাদ্রাসা | MadrasaKhoj';
        $listDesc = $filterUpazila->genitiveName() . ' যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ।';
    } elseif ($filterDistrict) {
        $listTitle = $filterDistrict->genitiveName() . ' মাদ্রাসা | MadrasaKhoj';
        $listDesc = $filterDistrict->genitiveName() . ' যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ।';
    } elseif ($filterType) {
        $listTitle = $filterType . ' মাদ্রাসা | MadrasaKhoj';
        $listDesc = 'বাংলাদেশের ' . $filterType . ' মাদ্রাসার যাচাই করা তালিকা — ঠিকানা, ফোন ও ভর্তির তথ্যসহ।';
    } elseif ($filterDivision) {
        $listTitle = $filterDivision->name_bn . ' বিভাগের মাদ্রাসা | MadrasaKhoj';
        $listDesc = $filterDivision->name_bn . ' বিভাগের যাচাই করা মাদ্রাসার তালিকা — ঠিকানা, ফোন, ধরন ও ভর্তির তথ্যসহ।';
    }
    // Breadcrumb: Home > Listing, plus the active filter as a third crumb.
    $breadcrumbItems = [
        ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
        ['name' => 'মাদ্রাসার তালিকা', 'url' => url('/madrasahs')],
    ];
    if ($filterUpazila) {
        $breadcrumbItems[] = ['name' => $filterUpazila->genitiveName() . ' মাদ্রাসা', 'url' => url()->full()];
    } elseif ($filterDistrict) {
        $breadcrumbItems[] = ['name' => $filterDistrict->genitiveName() . ' মাদ্রাসা', 'url' => url()->full()];
    } elseif ($filterType) {
        $breadcrumbItems[] = ['name' => $filterType . ' মাদ্রাসা', 'url' => url()->full()];
    } elseif ($filterDivision) {
        $breadcrumbItems[] = ['name' => $filterDivision->name_bn . ' বিভাগের মাদ্রাসা', 'url' => url()->full()];
    }
@endphp
@push('head')
@include('partials.breadcrumb-jsonld', ['items' => $breadcrumbItems])
@endpush
@section('title', $listTitle)
@section('meta_description', $listDesc)
@section('canonical', url('/madrasahs'))
@section('og_url', url('/madrasahs'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">মাদ্রাসার তালিকা</h1>
<p class="mt-1 text-sm text-stone-500">{{ $madrasahs->total() }}টি মাদ্রাসা পাওয়া গেছে</p>

<form action="{{ route('madrasahs.index') }}" method="GET" class="mt-4 grid gap-2 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100 sm:grid-cols-3 lg:grid-cols-4">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="নাম বা এলাকা দিয়ে খুঁজুন…" class="rounded-lg border px-3 py-2">
    <select name="division" class="rounded-lg border px-3 py-2">
        <option value="">সব বিভাগ</option>
        @foreach($divisions as $division)
            <option value="{{ $division->slug }}" @selected(request('division') === $division->slug)>{{ $division->name_bn }}</option>
        @endforeach
    </select>
    <select name="district" class="rounded-lg border px-3 py-2">
        <option value="">সব জেলা</option>
        @foreach($districts as $district)
            <option value="{{ $district->slug }}" @selected(request('district') === $district->slug)>{{ $district->name_bn }}</option>
        @endforeach
    </select>
    @if($selectedDistrict)
        <select name="upazila" class="rounded-lg border px-3 py-2">
            <option value="">সব উপজেলা ({{ $selectedDistrict->name_bn }})</option>
            @foreach($upazilas as $upazila)
                <option value="{{ $upazila->slug }}" @selected(request('upazila') === $upazila->slug)>{{ $upazila->name_bn }}</option>
            @endforeach
        </select>
    @else
        <select class="rounded-lg border bg-stone-50 px-3 py-2 text-stone-400" disabled>
            <option>উপজেলা — আগে জেলা বেছে নিন</option>
        </select>
    @endif
    <select name="type" class="rounded-lg border px-3 py-2">
        <option value="">সব ধরন</option>
        @foreach($types as $key => $label)
            <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="gender" class="rounded-lg border px-3 py-2">
        <option value="">ছেলে / মেয়ে — সব</option>
        @foreach($genders as $key => $label)
            <option value="{{ $key }}" @selected(request('gender') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="level" class="rounded-lg border px-3 py-2">
        <option value="">সব স্তর</option>
        @foreach($levels as $key => $label)
            <option value="{{ $key }}" @selected(request('level') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <label class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm">
        <input type="checkbox" name="residential" value="1" @checked(request()->boolean('residential'))> আবাসিক
    </label>
    <label class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm">
        <input type="checkbox" name="admission_open" value="1" @checked(request()->boolean('admission_open'))> ভর্তি খোলা আছে
    </label>
    <div class="flex gap-2 sm:col-span-3 lg:col-span-4">
        <button type="submit" class="rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white">ফিল্টার করুন</button>
        <a href="{{ route('madrasahs.index') }}" class="rounded-lg px-5 py-2 text-stone-600 underline">সব দেখুন</a>
    </div>
</form>

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">এই খোঁজে কোনো মাদ্রাসা পাওয়া যায়নি</p>
        <p class="mt-1 text-sm text-stone-500">ফিল্টার বদলে আবার চেষ্টা করুন, অথবা সব মাদ্রাসা দেখুন।</p>
    </div>
@else
    {{-- Comparison (Phase 3): tick 2 or 3 madrasahs, then compare side by
         side. The checkboxes belong to the compare form below via the
         `form` attribute, so each card can also hold its own favorite
         form (nested forms are invalid HTML). --}}
    <p class="mt-6 text-sm text-stone-600">তুলনা করতে ২ বা ৩টি মাদ্রাসা বেছে নিন, তারপর “তুলনা করুন” চাপুন।</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                {{-- Cover thumbnail (one per madrasah). No image at all
                     when there is no cover — no placeholder. --}}
                @if($madrasah->coverImageUrl())
                    <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="mb-4 block">
                        @include('partials.content-image', ['src' => $madrasah->coverImageUrl(), 'alt' => ($madrasah->name_bn ?? $madrasah->name) . ' এর ছবি', 'width' => $madrasah->cover_image_width ?? 1200, 'height' => $madrasah->cover_image_height ?? 800, 'class' => 'h-44 w-full rounded-lg object-cover'])
                    </a>
                @endif
                <div class="flex items-center justify-between gap-2">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-emerald-800">
                        <input type="checkbox" name="ids[]" value="{{ $madrasah->id }}" form="compare-form"> তুলনা করুন
                    </label>
                    <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST">
                        @csrf
                        <button type="submit" class="text-sm font-bold {{ in_array($madrasah->id, $favoriteIds, true) ? 'text-amber-600' : 'text-stone-400 hover:text-amber-600' }}" title="{{ in_array($madrasah->id, $favoriteIds, true) ? 'পছন্দ থেকে সরান' : 'পছন্দ করুন' }}">{{ in_array($madrasah->id, $favoriteIds, true) ? '★ পছন্দ করা হয়েছে' : '☆ পছন্দ করুন' }}</button>
                    </form>
                </div>
                <div class="mt-3">
                    <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $madrasah->typeLabel() }}</span>
                    @if($madrasah->levelLabel())
                        <span class="ml-1 inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">{{ $madrasah->levelLabel() }}</span>
                    @endif
                </div>
                <h2 class="mt-3 text-lg font-bold leading-snug text-emerald-950">
                    <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="hover:underline">{{ $madrasah->name_bn ?? $madrasah->name }}</a>
                </h2>
                <p class="text-sm text-stone-500">{{ $madrasah->name }}</p>
                <p class="mt-2 text-sm text-stone-600">{{ $madrasah->district?->name_bn }}{{ $madrasah->division ? ', '.$madrasah->division->name_bn.' বিভাগ' : '' }}</p>
                @if($madrasah->admission_open)
                    <p class="mt-2 text-sm font-semibold text-emerald-700">ভর্তি খোলা আছে</p>
                @endif
            </div>
        @endforeach
    </div>
    <form id="compare-form" action="{{ route('madrasahs.compare') }}" method="GET" class="mt-4">
        <button type="submit" class="rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white">তুলনা করুন</button>
    </form>
    <div class="mt-6">{{ $madrasahs->links() }}</div>
@endif
@endsection
