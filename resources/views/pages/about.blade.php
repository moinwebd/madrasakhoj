@extends('layouts.app')

@section('title', __('pages.about.title') . ' | ' . __('ui.site_name'))
@section('meta_description', __('pages.about.meta_description'))
@section('canonical', route('about.show'))
@section('og_url', route('about.show'))
@section('og_type', 'article')

@section('content')
<article class="card mt-3 p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ __('pages.about.title') }}</h1>
    @foreach(__('pages.about.intro') as $paragraph)
        <p class="mt-4 leading-relaxed text-stone-600">{{ $paragraph }}</p>
    @endforeach

    @include('pages.partials.sections', ['sections' => __('pages.about.sections')])
</article>
@endsection
