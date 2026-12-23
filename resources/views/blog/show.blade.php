@extends('layouts.app')

@section('title', $post->title . ' | MadrasaKhoj')
@section('meta_description', $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 155))
@section('canonical', url('/blog/' . $post->slug))
@section('og_url', url('/blog/' . $post->slug))
@section('og_type', 'article')
@section('og_title', $post->title)
@section('og_description', $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 155))

@push('head')
<meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
<meta property="article:modified_time" content="{{ $post->updated_at->toIso8601String() }}">
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $post->title,
    'description' => $post->excerpt,
    'datePublished' => $post->published_at->toIso8601String(),
    'dateModified' => $post->updated_at->toIso8601String(),
    'author' => ['@type' => 'Organization', 'name' => 'MadrasaKhoj'],
    'publisher' => ['@type' => 'Organization', 'name' => 'MadrasaKhoj'],
    'mainEntityOfPage' => url('/blog/' . $post->slug),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => __('ui.blog.heading'), 'url' => url('/blog')],
    ['name' => $post->title, 'url' => url('/blog/' . $post->slug)],
]])
@endpush

@section('content')
<a href="{{ route('blog.index') }}" class="text-sm text-emerald-800 underline">← {{ __('ui.blog.heading') }}</a>

<article class="mx-auto mt-4 max-w-3xl">
    <h1 class="text-3xl font-semibold leading-snug text-emerald-950">{{ $post->title }}</h1>
    <p class="mt-2 text-sm text-stone-500">{{ $post->published_at->translatedFormat('j F Y') }}</p>
    @if($post->excerpt)
        <p class="mt-4 text-lg leading-relaxed text-stone-700">{{ $post->excerpt }}</p>
    @endif
    <div class="prose-mk mt-4 leading-relaxed [&_h2]:mb-2 [&_h2]:mt-8 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-emerald-950 [&_p]:mb-4 [&_a]:font-semibold [&_a]:text-emerald-800 [&_a]:underline [&_h3]:mb-2 [&_h3]:mt-6 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-emerald-950 [&_ul]:mb-4 [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:mb-4 [&_ol]:list-decimal [&_ol]:pl-6 [&_blockquote]:mb-4 [&_blockquote]:border-r-0 [&_blockquote]:border-l-4 [&_blockquote]:border-emerald-800/40 [&_blockquote]:pl-4 [&_blockquote]:italic [&_blockquote]:text-stone-600">
        {!! $post->renderBody() !!}
    </div>
</article>

@if($recent->isNotEmpty())
    <section class="mx-auto mt-12 max-w-3xl">
        <h2 class="section-title">{{ __('ui.blog.recent') }}</h2>
        <ul class="mt-3 space-y-2">
            @foreach($recent as $item)
                <li><a href="{{ route('blog.show', $item->slug) }}" class="font-semibold text-emerald-800 underline">{{ $item->title }}</a>
                    <span class="text-sm text-stone-500">· {{ $item->published_at->translatedFormat('j F Y') }}</span></li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
