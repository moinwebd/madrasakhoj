@extends('layouts.app')

@section('title', ($madrasah->name_bn ?? $madrasah->name) . ' — মাদ্রাসাখোঁজ')
@section('meta_description', ($madrasah->name_bn ?? $madrasah->name) . ' — ' . ($madrasah->district?->name_bn ?? '') . ' জেলার ' . $madrasah->typeLabel() . ' মাদ্রাসা। ঠিকানা, ফোন ও ভর্তির তথ্য দেখুন।')
@section('canonical', url('/madrasahs/' . $madrasah->slug))
@section('og_url', url('/madrasahs/' . $madrasah->slug))
@section('og_type', 'profile')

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
@endphp
<script type="application/ld+json">
{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@endpush

@section('content')
<a href="{{ route('madrasahs.index') }}" class="text-sm text-emerald-800 underline">← সব মাদ্রাসা</a>

<article class="mt-3 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-100">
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
            <div><dt class="text-sm font-bold text-stone-500">ফোন</dt><dd class="mt-1"><a href="tel:{{ preg_replace('/[^0-9+]/', '', explode(',', $madrasah->phone)[0]) }}" class="font-semibold text-emerald-800">{{ $madrasah->phone }}</a></dd></div>
        @endif
        @if($madrasah->email)
            <div><dt class="text-sm font-bold text-stone-500">ইমেইল</dt><dd class="mt-1"><a href="mailto:{{ explode('/', $madrasah->email)[0] }}" class="text-emerald-800 underline">{{ $madrasah->email }}</a></dd></div>
        @endif
        @if($madrasah->website)
            <div><dt class="text-sm font-bold text-stone-500">ওয়েবসাইট</dt><dd class="mt-1"><a href="{{ $madrasah->website }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $madrasah->website }}</a></dd></div>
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
    </dl>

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

    <footer class="mt-8 border-t border-stone-100 pt-4 text-sm text-stone-500">
        @if($madrasah->source)
            <p>তথ্যের উৎস: {{ $madrasah->source }}</p>
        @endif
        @if($madrasah->last_verified_at)
            <p>শেষ যাচাই: {{ $madrasah->last_verified_at->format('d/m/Y') }}</p>
        @endif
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
