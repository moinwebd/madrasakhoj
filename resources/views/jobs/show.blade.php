@extends('layouts.app')

@section('title', $job->title . ' — ' . __('ui.site_name'))
@section('meta_description', $job->title . ' — ' . $job->madrasah->displayName() . ($job->district ? ', ' . $job->district->displayName() : '') . '। ' . __('ui.jobs.show_meta_suffix'))
@section('canonical', url('/chakri/' . $job->id))
@section('og_url', url('/chakri/' . $job->id))

@push('head')
{{-- JobPosting JSON-LD: only fields that actually exist are emitted. --}}
@php
    $jobSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => $job->title,
        'description' => \App\Support\HtmlSanitizer::plainText($job->description),
        'datePosted' => $job->created_at?->toDateString(),
        'validThrough' => $job->deadline?->toDateString(),
        'hiringOrganization' => [
            '@type' => 'EducationalOrganization',
            'name' => $job->madrasah->displayName(),
            'sameAs' => url('/madrasahs/' . $job->madrasah->slug),
        ],
        'jobLocation' => $job->district ? [
            '@type' => 'Place',
            'address' => [
                '@type' => 'PostalAddress',
                'addressRegion' => $job->district->displayName(),
                'addressCountry' => 'BD',
            ],
        ] : null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<script type="application/ld+json">
{!! json_encode($jobSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => __('ui.jobs.heading'), 'url' => url('/chakri')],
    ['name' => $job->title, 'url' => url('/chakri/' . $job->id)],
]])
@endpush
@section('content')
<a href="{{ route('jobs.index') }}" class="link text-sm">{{ __('ui.common.all_jobs') }}</a>

<article class="card mt-3 p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ $job->title }}</h1>
    <p class="mt-1 text-stone-600">
        <a href="{{ route('madrasahs.show', $job->madrasah->slug) }}" class="link">{{ $job->madrasah->displayName() }}</a>
        @if($job->district) · {{ $job->district->displayName() }} @endif
    </p>

    <dl class="mt-6 grid gap-4 border-t border-line pt-6 sm:grid-cols-2">
        @if($job->categoryLabel())
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.category') }}</dt><dd class="mt-1 font-semibold">{{ $job->categoryLabel() }}</dd></div>
        @endif
        @if($job->type)
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.type') }}</dt><dd class="mt-1">{{ $job->type }}</dd></div>
        @endif
        @if($job->vacancies)
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.vacancies') }}</dt><dd class="mt-1">{{ \App\Support\Numbers::format($job->vacancies) }}</dd></div>
        @endif
        @if($job->salary_min || $job->salary_max)
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.salary') }}</dt><dd class="mt-1">{{ $job->salary_min }}{{ $job->salary_max ? ' – ' . $job->salary_max : '' }}</dd></div>
        @else
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.salary') }}</dt><dd class="mt-1 text-stone-500">{{ __('ui.jobs.salary_not_mentioned') }}</dd></div>
        @endif
        @if($job->qualification)
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.qualification') }}</dt><dd class="mt-1">{{ $job->qualification }}</dd></div>
        @endif
        @if($job->genderRequirementLabel())
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.gender_requirement') }}</dt><dd class="mt-1">{{ $job->genderRequirementLabel() }}</dd></div>
        @endif
        @if($job->deadline)
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.deadline') }}</dt><dd class="mt-1">{{ $job->deadline->format('d/m/Y') }} @if($job->isDeadlineSoon())<span class="ml-1 inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-900">{{ __('ui.jobs.deadline_soon') }}</span>@endif</dd></div>
        @endif
        @if($job->contact)
            <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.jobs.contact') }}</dt><dd class="mt-1 font-semibold">{{ $job->contact }}</dd></div>
        @endif
    </dl>

    @if($job->description)
        {{-- Sanitized HTML from the description editor (b / i / u /
             lists / links); old plain-text descriptions render escaped
             with line breaks kept — see HtmlSanitizer. --}}
        <div class="rich-text mt-6 leading-relaxed">{!! \App\Support\HtmlSanitizer::renderDescription($job->description) !!}</div>
    @endif

    <section class="mt-8 border-t border-line pt-6">
        <h2 class="section-title">{{ __('ui.jobs.apply_heading') }}</h2>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.jobs.apply_note') }}</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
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
                <label for="name" class="field-label">{{ __('ui.jobs.your_name') }} *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255"
                       class="field">
            </div>
            <div>
                <label for="phone" class="field-label">{{ __('ui.jobs.phone') }} *</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" required maxlength="50"
                       class="field">
            </div>
            <div>
                <label for="message" class="field-label">{{ __('ui.jobs.message') }}</label>
                <textarea id="message" name="message" rows="3" maxlength="2000"
                          class="field">{{ old('message') }}</textarea>
            </div>
            <button type="submit" class="btn-primary">{{ __('ui.jobs.submit_application') }}</button>
        </form>
    </section>
</article>
@endsection
