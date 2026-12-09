@extends('layouts.app')

@section('title', __('ui.notices.title'))
@section('meta_description', __('ui.notices.meta'))
@section('canonical', url('/notices'))
@section('og_url', url('/notices'))
@push('head')
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => __('ui.notices.heading'), 'url' => url('/notices')],
]])
@endpush

@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.notices.heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.notices.note') }}</p>

@if($notices->isEmpty())
    <p class="mt-6 rounded-xl bg-white p-6 text-stone-500 shadow-sm ring-1 ring-stone-100">{{ __('ui.notices.empty') }}</p>
@else
    <div class="mt-6 space-y-4">
        @foreach($notices as $notice)
            <article class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100">
                <h2 class="text-lg font-bold text-emerald-950">{{ $notice->title }}</h2>
                <p class="mt-1 text-sm text-stone-500">
                    @if($notice->madrasah)
                        <a href="{{ route('madrasahs.show', $notice->madrasah->slug) }}" class="font-semibold text-emerald-800 underline">{{ $notice->madrasah->displayName() }}</a> ·
                    @endif
                    @if($notice->publish_date)
                        {{ $notice->publish_date->format('d/m/Y') }}
                    @else
                        {{ $notice->created_at->format('d/m/Y') }}
                    @endif
                </p>
                <p class="mt-3 whitespace-pre-line leading-relaxed">{{ $notice->body }}</p>
            </article>
        @endforeach
    </div>
    <div class="mt-6">{{ $notices->links() }}</div>
@endif
@endsection
