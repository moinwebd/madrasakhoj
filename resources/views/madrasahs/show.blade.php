@extends('layouts.app')

@section('title', ($madrasah->name_bn ?? $madrasah->name) . ' — মাদ্রাসাখোঁজ')
@section('meta_description', ($madrasah->name_bn ?? $madrasah->name) . ' — ' . ($madrasah->district?->name_bn ?? '') . ' জেলার ' . $madrasah->typeLabel() . ' মাদ্রাসা। ঠিকানা, ফোন ও ভর্তির তথ্য দেখুন।')
@section('canonical', url('/madrasahs/' . $madrasah->slug))
@section('og_url', url('/madrasahs/' . $madrasah->slug))
@section('og_type', 'profile')
{{-- OG image: the cover photo when the madrasah has one, otherwise
     the square logo fallback from the layout. --}}
@if($madrasah->coverImageUrl())
    @section('og_image', $madrasah->coverImageUrl())
    @section('og_image_alt', ($madrasah->name_bn ?? $madrasah->name) . ' এর ছবি')
@endif

@push('head')
{{-- JSON-LD: only fields that actually exist are emitted.
     Missing fields are left out entirely — never invented. --}}
@php
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => $madrasah->name,
        'alternateName' => $madrasah->name_bn,
        'description' => $madrasah->description,
        'telephone' => $madrasah->phone,
        'email' => $madrasah->email,
        'url' => $madrasah->website ?: url('/madrasahs/' . $madrasah->slug),
        'foundingDate' => $madrasah->founded_year ? (string) $madrasah->founded_year : null,
        'identifier' => $madrasah->eiin ? ['@type' => 'PropertyValue', 'name' => 'EIIN', 'value' => $madrasah->eiin] : null,
    ], fn ($v) => $v !== null && $v !== '');
    if ($madrasah->address || $madrasah->district || $madrasah->upazila) {
        $schema['address'] = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $madrasah->address,
            'addressLocality' => $madrasah->upazila?->name_bn,
            'addressRegion' => $madrasah->district?->name_bn,
            'addressCountry' => 'BD',
        ], fn ($v) => $v !== null && $v !== '');
    }
    // AggregateRating only when at least one APPROVED review exists —
    // never a made-up rating.
    if ($averageRating !== null) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $averageRating,
            'reviewCount' => $reviewsCount,
        ];
    }
@endphp
<script type="application/ld+json">
{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
{{-- Breadcrumb: Home > District > Upazila (when known) > Madrasah. --}}
@php
    $breadcrumbItems = [
        ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
    ];
    if ($madrasah->district) {
        $breadcrumbItems[] = ['name' => $madrasah->district->genitiveName() . ' মাদ্রাসা', 'url' => url('/jela/' . $madrasah->district->slug)];
    }
    if ($madrasah->upazila) {
        $breadcrumbItems[] = ['name' => $madrasah->upazila->genitiveName() . ' মাদ্রাসা', 'url' => url('/upazila/' . $madrasah->upazila->slug)];
    }
    $breadcrumbItems[] = ['name' => $madrasah->name_bn ?? $madrasah->name, 'url' => url('/madrasahs/' . $madrasah->slug)];
@endphp
@include('partials.breadcrumb-jsonld', ['items' => $breadcrumbItems])
@endpush

@section('content')
<a href="{{ route('madrasahs.index') }}" class="text-sm text-emerald-800 underline">← সব মাদ্রাসা</a>

<article class="mt-3 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-100">
    {{-- Cover photo (one per madrasah). Nothing is shown when there is
         no cover — no placeholder, no fake image. --}}
    @if($madrasah->coverImageUrl())
        @include('partials.content-image', ['src' => $madrasah->coverImageUrl(), 'alt' => ($madrasah->name_bn ?? $madrasah->name) . ' এর ছবি', 'width' => $madrasah->cover_image_width ?? 1200, 'height' => $madrasah->cover_image_height ?? 800, 'class' => 'mb-5 w-full rounded-xl object-cover'])
    @endif
    <div class="flex flex-wrap gap-2">
        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $madrasah->typeLabel() }}</span>
        @if($madrasah->levelLabel())
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">{{ $madrasah->levelLabel() }}</span>
        @endif
        @if($madrasah->genderLabel())
            <span class="rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-900">{{ $madrasah->genderLabel() }}</span>
        @endif
        @if($madrasah->residential)
            <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-900">আবাসিক</span>
        @endif
        @if($madrasah->admission_open)
            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-900">ভর্তি খোলা আছে</span>
        @endif
    </div>

    <h1 class="mt-4 text-2xl font-bold leading-snug text-emerald-950 sm:text-3xl">{{ $madrasah->name_bn ?? $madrasah->name }}</h1>
    <p class="text-stone-500">{{ $madrasah->name }}</p>

    <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST" class="mt-4">
        @csrf
        <button type="submit" class="rounded-lg px-4 py-2 text-sm font-bold ring-1 {{ $isFavorite ? 'bg-amber-100 text-amber-800 ring-amber-300' : 'bg-white text-stone-700 ring-stone-200 hover:ring-amber-400' }}">{{ $isFavorite ? '★ পছন্দ করা হয়েছে — তালিকা থেকে সরান' : '☆ পছন্দের তালিকায় যোগ করুন' }}</button>
    </form>

    @if($madrasah->description)
        <p class="mt-4 leading-relaxed">{{ $madrasah->description }}</p>
    @endif

    <dl class="mt-6 grid gap-4 border-t border-stone-100 pt-6 sm:grid-cols-2">
        @if($madrasah->address)
            <div><dt class="text-sm font-bold text-stone-500">ঠিকানা</dt><dd class="mt-1">{{ $madrasah->address }}</dd></div>
        @endif
        <div><dt class="text-sm font-bold text-stone-500">জেলা / বিভাগ</dt>
            <dd class="mt-1">
                @if($madrasah->upazila)
                    <a href="{{ route('upazilas.show', $madrasah->upazila->slug) }}" class="text-emerald-800 underline">{{ $madrasah->upazila->name_bn }}</a> উপজেলা,
                @endif
                @if($madrasah->district)
                    <a href="{{ route('districts.show', $madrasah->district->slug) }}" class="text-emerald-800 underline">{{ $madrasah->district->name_bn }}</a>
                @endif
                @if($madrasah->division)
                    , {{ $madrasah->division->name_bn }} বিভাগ
                @endif
            </dd>
        </div>
        @if($madrasah->phone)
            <div><dt class="text-sm font-bold text-stone-500">ফোন</dt><dd class="mt-1"><a href="{{ route('madrasahs.contact', [$madrasah->slug, 'phone']) }}" class="font-semibold text-emerald-800">{{ $madrasah->phone }}</a></dd></div>
        @endif
        @if($madrasah->email)
            <div><dt class="text-sm font-bold text-stone-500">ইমেইল</dt><dd class="mt-1"><a href="{{ route('madrasahs.contact', [$madrasah->slug, 'email']) }}" class="text-emerald-800 underline">{{ $madrasah->email }}</a></dd></div>
        @endif
        @if($madrasah->website)
            <div><dt class="text-sm font-bold text-stone-500">ওয়েবসাইট</dt><dd class="mt-1"><a href="{{ route('madrasahs.contact', [$madrasah->slug, 'website']) }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $madrasah->website }}</a></dd></div>
        @endif
        @if($madrasah->founded_year)
            <div><dt class="text-sm font-bold text-stone-500">প্রতিষ্ঠার সাল</dt><dd class="mt-1">{{ $madrasah->founded_year }}</dd></div>
        @endif
        @if($madrasah->muhtamim)
            <div><dt class="text-sm font-bold text-stone-500">মুহতামিম / অধ্যক্ষ</dt><dd class="mt-1">{{ $madrasah->muhtamim }}</dd></div>
        @endif
        @if($madrasah->teachers_count)
            <div><dt class="text-sm font-bold text-stone-500">শিক্ষক সংখ্যা</dt><dd class="mt-1">{{ $madrasah->teachers_count }}</dd></div>
        @endif
        @if($madrasah->students_count)
            <div><dt class="text-sm font-bold text-stone-500">ছাত্র সংখ্যা</dt><dd class="mt-1">{{ $madrasah->students_count }}</dd></div>
        @endif
        @if($madrasah->eiin)
            <div><dt class="text-sm font-bold text-stone-500">EIIN</dt><dd class="mt-1">{{ $madrasah->eiin }}</dd></div>
        @endif
        @if($madrasah->departments)
            <div><dt class="text-sm font-bold text-stone-500">বিভাগসমূহ</dt><dd class="mt-1 whitespace-pre-line">{{ $madrasah->departments }}</dd></div>
        @endif
        @if($madrasah->facilities)
            <div><dt class="text-sm font-bold text-stone-500">সুবিধা</dt><dd class="mt-1 whitespace-pre-line">{{ $madrasah->facilities }}</dd></div>
        @endif
        @if($madrasah->boards)
            <div><dt class="text-sm font-bold text-stone-500">শিক্ষা বোর্ড</dt><dd class="mt-1 whitespace-pre-line">{{ $madrasah->boards }}</dd></div>
        @endif
    </dl>

    {{-- Admission info (Phase 2): open/closed + free-text details. --}}
    @if($madrasah->admission_open || $madrasah->admission_info)
        <section class="mt-6 rounded-xl bg-emerald-50/70 p-4 ring-1 ring-emerald-100">
            <h2 class="font-bold text-emerald-950">ভর্তির তথ্য</h2>
            @if($madrasah->admission_open)
                <p class="mt-1 inline-block rounded-full bg-emerald-700 px-3 py-1 text-sm font-bold text-white">ভর্তি চলছে</p>
            @endif
            @if($madrasah->admission_info)
                <p class="mt-2 whitespace-pre-line leading-relaxed">{{ $madrasah->admission_info }}</p>
            @endif
        </section>
    @endif

    @if($madrasah->address)
        <a class="mt-6 inline-block rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white"
           href="https://www.google.com/maps/search/?api=1&query={{ urlencode($madrasah->name . ' ' . $madrasah->address) }}" target="_blank" rel="noopener">ম্যাপে দেখুন</a>
    @endif

    @if($madrasah->jobs->isNotEmpty())
        <section class="mt-8 border-t border-stone-100 pt-6">
            <h2 class="text-lg font-bold text-emerald-950">এই মাদ্রাসার চাকরির বিজ্ঞপ্তি</h2>
            <ul class="mt-3 space-y-2">
                @foreach($madrasah->jobs as $job)
                    <li><a href="{{ route('jobs.show', $job->id) }}" class="text-emerald-800 underline">{{ $job->title }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Verified reviews (Phase 3): only admin-approved reviews are shown,
         with the average rating. A pending review is never visible here. --}}
    <section class="mt-8 border-t border-stone-100 pt-6">
        <h2 class="text-lg font-bold text-emerald-950">রিভিউ</h2>

        @if($averageRating !== null)
            <p class="mt-2 text-lg">
                <span class="font-bold text-amber-600">{{ str_repeat('★', (int) round($averageRating)) }}{{ str_repeat('☆', 5 - (int) round($averageRating)) }}</span>
                <span class="font-bold">{{ \App\Support\Bengali::digits(number_format($averageRating, 1)) }}</span>
                <span class="text-sm text-stone-500">({{ \App\Support\Bengali::digits($reviewsCount) }}টি রিভিউ)</span>
            </p>
        @else
            <p class="mt-2 text-sm text-stone-500">এখনো কোনো রিভিউ নেই — প্রথম রিভিউটি আপনিই লিখুন।</p>
        @endif

        @if($madrasah->approvedReviews->isNotEmpty())
            <ul class="mt-4 space-y-3">
                @foreach($madrasah->approvedReviews as $review)
                    <li class="rounded-lg bg-stone-50 p-4 ring-1 ring-stone-100">
                        <p class="text-sm">
                            <span class="font-bold text-emerald-900">{{ $review->name }}</span>
                            <span class="ml-2 font-bold text-amber-600">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                            <span class="ml-2 text-stone-400">{{ $review->created_at->format('d/m/Y') }}</span>
                        </p>
                        <p class="mt-2">{{ $review->comment }}</p>
                    </li>
                @endforeach
            </ul>
        @endif

        <form action="{{ route('reviews.store', $madrasah->slug) }}" method="POST" class="mt-6 rounded-xl bg-emerald-50/60 p-4 ring-1 ring-emerald-100">
            @csrf
            <h3 class="font-bold text-emerald-950">রিভিউ লিখুন</h3>
            <p class="mt-1 text-xs text-stone-500">রিভিউটি যাচাইয়ের পর প্রোফাইলে দেখা যাবে।</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="review-name" class="text-sm font-bold">আপনার নাম *</label>
                    <input id="review-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="mt-1 w-full rounded-lg border px-3 py-2">
                    @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="review-rating" class="text-sm font-bold">রেটিং *</label>
                    <select id="review-rating" name="rating" required class="mt-1 w-full rounded-lg border px-3 py-2">
                        <option value="">বেছে নিন</option>
                        <option value="5" @selected(old('rating') == '5')>৫ — খুব ভালো</option>
                        <option value="4" @selected(old('rating') == '4')>৪ — ভালো</option>
                        <option value="3" @selected(old('rating') == '3')>৩ — মোটামুটি</option>
                        <option value="2" @selected(old('rating') == '2')>২ — খারাপ</option>
                        <option value="1" @selected(old('rating') == '1')>১ — খুব খারাপ</option>
                    </select>
                    @error('rating')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="mt-3">
                <label for="review-comment" class="text-sm font-bold">আপনার মতামত *</label>
                <textarea id="review-comment" name="comment" required maxlength="2000" rows="3" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('comment') }}</textarea>
                @error('comment')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="mt-3 rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white">রিভিউ জমা দিন</button>
        </form>
    </section>

    <footer class="mt-8 border-t border-stone-100 pt-4 text-sm text-stone-500">
        @if($madrasah->source)
            <p>তথ্যের উৎস: {{ $madrasah->source }}</p>
        @endif
        @if($madrasah->last_verified_at)
            <p>শেষ যাচাই: {{ $madrasah->last_verified_at->format('d/m/Y') }}</p>
        @endif
        <p>শেষ আপডেট: {{ $madrasah->updated_at->format('d/m/Y') }}</p>
        @if($madrasah->data_notes)
            <p class="mt-2 rounded-lg bg-amber-50 p-3 text-amber-900">যাচাই বাকি তথ্য: {{ $madrasah->data_notes }}</p>
        @endif
        <p class="mt-2">তথ্য ভুল মনে হলে মাদ্রাসা কর্তৃপক্ষ সংশোধনের অনুরোধ করতে পারেন।</p>
        <p class="mt-2">
            <a href="{{ route('claims.create', $madrasah->slug) }}" class="font-semibold text-emerald-800 underline">এই প্রোফাইলটি আমার — দাবি করুন</a>
        </p>
    </footer>
</article>
@endsection
