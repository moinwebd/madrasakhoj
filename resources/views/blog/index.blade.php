@extends('layouts.app')

@section('title', __('ui.blog.title'))
@section('meta_description', __('ui.blog.meta'))
@section('canonical', url('/blog'))
@section('og_url', url('/blog'))
@section('og_title', __('ui.blog.title'))
@section('og_description', __('ui.blog.meta'))

@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.blog.heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.blog.intro') }}</p>

@if($posts->isEmpty())
    <div class="card mt-6 p-8 text-center">
        <p class="text-lg font-semibold">{{ __('ui.blog.empty') }}</p>
    </div>
@else
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($posts as $post)
            <article class="card p-5">
                <p class="text-xs text-stone-500">{{ $post->published_at->translatedFormat('j F Y') }}</p>
                <h2 class="mt-1 text-lg font-semibold text-emerald-950">
                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:underline">{{ $post->title }}</a>
                </h2>
                @if($post->excerpt)
                    <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $post->excerpt }}</p>
                @endif
                <a href="{{ route('blog.show', $post->slug) }}" class="mt-3 inline-block text-sm font-semibold text-emerald-800 underline">{{ __('ui.blog.read_more') }}</a>
            </article>
        @endforeach
    </div>
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @include('partials.results-range', ['paginator' => $posts])
        <div>{{ $posts->links() }}</div>
    </div>
@endif
@endsection
