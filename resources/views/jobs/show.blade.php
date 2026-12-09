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
{!! json_encode($jobSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
    ['name' => 'মাদ্রাসার চাকরি', 'url' => url('/chakri')],
    ['name' => $job->title, 'url' => url('/chakri/' . $job->id)],
]])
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

    <section class="mt-8 border-t border-stone-100 pt-6">
        <h2 class="text-lg font-bold text-emerald-950">অনলাইনে আবেদন করুন</h2>
        <p class="mt-1 text-sm text-stone-500">আবেদন শুধু ডাটাবেসে জমা হয় — কোনো ইমেইল পাঠানো হয় না। অ্যাডমিন আবেদনটি দেখে মাদ্রাসাকে জানাবেন।</p>

        @if($errors->any())
            <div class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-900">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('jobs.apply', $job->id) }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-sm font-bold text-stone-700">আপনার নাম *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
            <div>
                <label for="phone" class="block text-sm font-bold text-stone-700">ফোন *</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" required maxlength="50"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
            <div>
                <label for="message" class="block text-sm font-bold text-stone-700">বার্তা</label>
                <textarea id="message" name="message" rows="3" maxlength="2000"
                          class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">{{ old('message') }}</textarea>
            </div>
            <button type="submit" class="rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">আবেদন জমা দিন</button>
        </form>
    </section>
</article>
@endsection
