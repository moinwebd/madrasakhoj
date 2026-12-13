@extends('layouts.app')

@section('title', __('pages.about.title') . ' | ' . __('ui.site_name'))
@section('meta_description', __('pages.about.meta_description'))
@section('canonical', route('about.show'))
@section('og_url', route('about.show'))
@section('og_type', 'article')

@section('content')
@php
    // The six sections keep their original order and wording from
    // lang/*/pages.php — only the presentation changes here.
    $about = __('pages.about');
    $sections = $about['sections'];
    // Feature cards: route + icon live here, title + text in the
    // lang files (same order). "বিস্তারিত দেখুন" points at the
    // listing — profiles are reached from there.
    $features = [
        ['route' => 'madrasahs.index', 'icon' => 'search'],
        ['route' => 'favorites.index', 'icon' => 'heart'],
        ['route' => 'madrasahs.index', 'icon' => 'eye'],
        ['route' => 'jobs.index', 'icon' => 'briefcase'],
        ['route' => 'notices.index', 'icon' => 'bell'],
        ['route' => 'submissions.create', 'icon' => 'plus'],
    ];
@endphp
<div class="about-page pb-4 sm:pb-6">
    {{-- Hero: asymmetric — text left, geometric motif right. --}}
    <section class="about-hero card overflow-hidden" aria-labelledby="about-hero-heading">
        <div class="grid lg:grid-cols-[1.15fr_0.85fr]">
            <div class="p-6 sm:p-10">
                <p class="eyebrow">{{ $about['hero']['eyebrow'] }}</p>
                <h1 id="about-hero-heading" class="mt-3 text-3xl leading-[1.3] font-bold text-emerald-950 sm:text-4xl">{{ $about['hero']['heading'] }}</h1>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-stone-600">{{ $about['intro'][0] }}</p>
                <p class="mt-6">
                    <a href="{{ route('madrasahs.index') }}" class="btn-gold">
                        @include('partials.icon', ['name' => 'search', 'class' => 'h-5 w-5'])
                        {{ $about['hero']['cta'] }}
                    </a>
                </p>
            </div>
            <div class="about-motif relative flex min-h-44 items-center justify-center lg:min-h-full" aria-hidden="true">
                <span class="flex h-20 w-20 items-center justify-center rounded-full bg-white text-emerald-900 ring-2 ring-amber-400">
                    @include('partials.icon', ['name' => 'book-open', 'class' => 'h-9 w-9'])
                </span>
            </div>
        </div>
    </section>

    {{-- 1. What is MadrasaKhoj — info card + real statistics. --}}
    <section class="mt-10 sm:mt-14" aria-labelledby="about-what">
        <h2 id="about-what" class="about-h2 text-2xl font-semibold">{{ $sections[0]['heading'] }}</h2>
        <div class="card mt-6 p-6 sm:p-8">
            <div class="flex items-start gap-4">
                <span class="stat-icon shrink-0">
                    @include('partials.icon', ['name' => 'book-open', 'class' => 'h-5 w-5'])
                </span>
                <p class="leading-relaxed text-stone-600">{{ $sections[0]['paragraphs'][0] }}</p>
            </div>
            <dl class="mt-8 grid grid-cols-2 gap-x-4 gap-y-6 border-t border-line pt-6 sm:grid-cols-5">
                @foreach($about['stats'] as $stat)
                    <div @class(['col-span-2 sm:col-span-1' => $loop->last])>
                        <dt class="sr-only">{{ $stat['label'] }}</dt>
                        <dd class="about-stat-num text-2xl font-bold sm:text-3xl">{{ ($stat['dynamic'] ?? false) ? \App\Support\Numbers::format($madrasahCount) : $stat['value'] }}</dd>
                        <dd class="mt-1 text-sm font-semibold text-stone-600">{{ $stat['label'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- 2. Why this directory — three points from the paragraph. --}}
    <section class="mt-10 sm:mt-14" aria-labelledby="about-why">
        <h2 id="about-why" class="about-h2 text-2xl font-semibold">{{ $sections[1]['heading'] }}</h2>
        <p class="mt-4 max-w-3xl leading-relaxed text-stone-600">{{ $sections[1]['paragraphs'][0] }}</p>
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach($about['why_points'] as $point)
                <div class="card card-hover p-5">
                    <span class="stat-icon">
                        @include('partials.icon', ['name' => $point['icon'], 'class' => 'h-5 w-5'])
                    </span>
                    <h3 class="mt-3 font-semibold text-emerald-950">{{ $point['title'] }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ $point['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 3. How information is verified — three steps on a rail. --}}
    <section class="mt-10 sm:mt-14" aria-labelledby="about-verify">
        <h2 id="about-verify" class="about-h2 text-2xl font-semibold">{{ $sections[2]['heading'] }}</h2>
        <p class="mt-4 max-w-3xl leading-relaxed text-stone-600">{{ $sections[2]['paragraphs'][0] }}</p>
        <ol class="mt-8">
            @foreach($about['verify_steps'] as $step)
                <li class="about-step">
                    <span class="about-step-num" aria-hidden="true">{{ $step['num'] }}</span>
                    <h3 class="font-semibold text-emerald-950">{{ $step['title'] }}</h3>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-stone-600">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- 4. What you can do on the site — six linked features. --}}
    <section class="mt-10 sm:mt-14" aria-labelledby="about-features">
        <h2 id="about-features" class="about-h2 text-2xl font-semibold">{{ $sections[3]['heading'] }}</h2>
        <p class="mt-4 max-w-3xl leading-relaxed text-stone-600">{{ $sections[3]['paragraphs'][0] }}</p>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($features as $index => $feature)
                <a href="{{ route($feature['route']) }}" class="about-feature card card-hover group flex gap-4 p-5 @if($index === 0) bg-emerald-50/60 @endif">
                    <span class="stat-icon shrink-0">
                        @include('partials.icon', ['name' => $feature['icon'], 'class' => 'h-5 w-5'])
                    </span>
                    <span class="min-w-0">
                        <span class="flex items-center gap-1.5 font-semibold text-emerald-950">
                            {{ $about['features'][$index]['title'] }}
                            <span class="about-arrow inline-flex text-emerald-800">
                                @include('partials.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
                            </span>
                        </span>
                        <span class="mt-1 block text-sm leading-relaxed text-stone-600">{{ $about['features'][$index]['text'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- 5. Who runs it — quiet dark band. --}}
    <section class="mt-10 sm:mt-14" aria-labelledby="about-operator">
        <div class="rounded-[1.25rem] bg-emerald-950 px-6 py-8 text-center sm:px-10">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-amber-300 ring-1 ring-white/20">
                @include('partials.icon', ['name' => 'users', 'class' => 'h-6 w-6'])
            </span>
            <h2 id="about-operator" class="mt-4 text-xl font-semibold text-white">{{ $sections[4]['heading'] }}</h2>
            <p class="mx-auto mt-2 max-w-xl leading-relaxed text-emerald-100/90">{{ $sections[4]['paragraphs'][0] }}</p>
        </div>
    </section>

    {{-- 6. Contact — sage band with a mail action. --}}
    <section class="mt-10 sm:mt-14" aria-labelledby="about-contact">
        <div class="rounded-[1.25rem] bg-emerald-50 px-6 py-8 sm:px-10">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="about-contact" class="about-h2 text-xl font-semibold">{{ $sections[5]['heading'] }}</h2>
                    <p class="mt-2 max-w-2xl leading-relaxed text-stone-600">{{ $sections[5]['paragraphs'][0] }}</p>
                </div>
                <a href="mailto:admin@madrasakhoj.com" class="btn-primary shrink-0">
                    @include('partials.icon', ['name' => 'mail', 'class' => 'h-5 w-5'])
                    {{ $about['contact_cta'] }}
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
