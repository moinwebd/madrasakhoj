@extends('layouts.app')

@section('title', $board . ' — মাদ্রাসার তালিকা | ' . __('ui.site_name'))
@section('meta_description', __('ui.location.board_intro', ['board' => $board]))
@section('canonical', url('/board/' . $slug))
@section('og_url', url('/board/' . $slug))
@section('og_title', $board . ' — মাদ্রাসার তালিকা')
@section('og_description', __('ui.location.board_intro', ['board' => $board]))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $board . ' — মাদ্রাসার তালিকা',
    'description' => __('ui.location.board_intro', ['board' => $board]),
    'url' => url('/board/' . $slug),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => $board, 'url' => url('/board/' . $slug)],
]])
@endpush

@section('content')
<h1 class="mt-3 text-2xl font-semibold text-emerald-950">{{ $board }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ trans_choice('ui.counts.verified_madrasahs', $madrasahs->total(), ['count' => \App\Support\Numbers::format($madrasahs->total())]) }}</p>

<p class="mt-4 leading-relaxed">{{ __('ui.location.board_intro', ['board' => $board]) }}</p>

@if($madrasahs->isEmpty())
    <div class="card mt-6 p-8 text-center">
        <p class="text-lg font-semibold">{{ __('ui.location.board_empty') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.location.empty_hint') }}</p>
    </div>
@else
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            @include('partials.madrasah-card', ['madrasah' => $madrasah, 'variant' => 'link'])
        @endforeach
    </div>
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @include('partials.results-range', ['paginator' => $madrasahs])
        <div>{{ $madrasahs->links() }}</div>
    </div>
@endif

@if($otherBoards->isNotEmpty())
    <section class="mt-10">
        <h2 class="section-title">{{ __('ui.location.other_boards') }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($otherBoards as $other)
                <a href="{{ route('boards.show', $other['slug']) }}" class="chip">{{ $other['name'] }} ({{ \App\Support\Numbers::format($other['count']) }})</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
