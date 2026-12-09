@extends('layouts.app')

@section('title', $job->title . ' — মাদ্রাসাখোঁজ')
@section('meta_description', $job->title . ' — ' . ($job->madrasah->name_bn ?? $job->madrasah->name) . ($job->district ? ', ' . $job->district->name_bn : '') . '। মাদ্রাসার চাকরির যাচাই করা বিজ্ঞপ্তি।')
@section('canonical', url('/chakri/' . $job->id))
@section('og_url', url('/chakri/' . $job->id))

@push('head')
{{-- JobPosting JSON-LD: only fields that actually exist are emitted. --}}
@php
    $jobSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => $job->title,
        'description' => $job->description,
        'datePosted' => $job->created_at?->toDateString(),
        'validThrough' => $job->deadline?->toDateString(),
        'hiringOrganization' => [
            '@type' => 'EducationalOrganization',
            'name' => $job->madrasah->name_bn ?? $job->madrasah->name,
            'sameAs' => url('/madrasahs/' . $job->madrasah->slug),
        ],
        'jobLocation' => $job->district ? [
            '@type' => 'Place',
            'address' => [
                '@type' => 'PostalAddress',
                'addressRegion' => $job->district->name_bn,
                'addressCountry' => 'BD',
            ],
        ] : null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<script type="application/ld+json">
{!! json_encode($jobSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush
@section('content')
<a href="{{ route('jobs.index') }}" class="text-sm text-emerald-800 underline">← সব চাকরি</a>

<article class="mt-3 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-100">
    <h1 class="text-2xl font-bold text-emerald-950">{{ $job->title }}</h1>
    <p class="mt-1 text-stone-600">
        <a href="{{ route('madrasahs.show', $job->madrasah->slug) }}" class="font-semibold text-emerald-800 underline">{{ $job->madrasah->name_bn ?? $job->madrasah->name }}</a>
        @if($job->district) · {{ $job->district->name_bn }} @endif
    </p>

    <dl class="mt-6 grid gap-4 border-t border-stone-100 pt-6 sm:grid-cols-2">
        @if($job->type)
            <div><dt class="text-sm font-bold text-stone-500">পদের ধরন</dt><dd class="mt-1">{{ $job->type }}</dd></div>
        @endif
        @if($job->salary_min || $job->salary_max)
            <div><dt class="text-sm font-bold text-stone-500">বেতন</dt><dd class="mt-1">{{ $job->salary_min }}{{ $job->salary_max ? ' – ' . $job->salary_max : '' }}</dd></div>
        @else
            <div><dt class="text-sm font-bold text-stone-500">বেতন</dt><dd class="mt-1 text-stone-500">উল্লেখ করা হয়নি</dd></div>
        @endif
        @if($job->deadline)
            <div><dt class="text-sm font-bold text-stone-500">আবেদনের শেষ তারিখ</dt><dd class="mt-1">{{ $job->deadline->format('d/m/Y') }}</dd></div>
        @endif
        @if($job->contact)
            <div><dt class="text-sm font-bold text-stone-500">যোগাযোগ</dt><dd class="mt-1 font-semibold">{{ $job->contact }}</dd></div>
        @endif
    </dl>

    @if($job->description)
        <p class="mt-6 leading-relaxed">{{ $job->description }}</p>
    @endif

    <p class="mt-6 text-sm text-stone-500">আবেদন করতে উপরের যোগাযোগের মাধ্যমে মাদ্রাসার সঙ্গে সরাসরি যোগাযোগ করুন। অনলাইনে আবেদনের ব্যবস্থা পরে আসবে।</p>
</article>
@endsection
