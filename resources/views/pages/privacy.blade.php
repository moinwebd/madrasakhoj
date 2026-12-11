@extends('layouts.app')

@section('title', __('pages.privacy.title') . ' | ' . __('ui.site_name'))
@section('meta_description', __('pages.privacy.meta_description'))
@section('canonical', route('privacy.show'))
@section('og_url', route('privacy.show'))
@section('og_type', 'article')

@section('content')
<article class="card mt-3 p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ __('pages.privacy.title') }}</h1>
    <p class="mt-2 text-sm text-stone-500">{{ __('pages.privacy.updated') }}</p>
    @foreach(__('pages.privacy.intro') as $paragraph)
        <p class="mt-4 leading-relaxed text-stone-600">{{ $paragraph }}</p>
    @endforeach

    @include('pages.partials.sections', ['sections' => __('pages.privacy.sections')])
</article>
@endsection
