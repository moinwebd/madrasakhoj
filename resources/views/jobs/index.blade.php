@extends('layouts.app')

@section('title', __('ui.jobs.title'))
@section('meta_description', __('ui.jobs.meta'))
@section('canonical', url('/chakri'))
@section('og_url', url('/chakri'))
@push('head')
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => __('ui.site_name'), 'url' => url('/')],
    ['name' => __('ui.jobs.heading'), 'url' => url('/chakri')],
]])
@endpush
@section('content')
<h1 class="text-2xl font-bold text-emerald-950 sm:text-3xl">{{ __('ui.jobs.heading') }}</h1>
<p class="page-sub">{{ __('ui.jobs.note') }}</p>

@if($jobs->isEmpty())
    <div class="card mt-6 p-8 text-center">
        <p class="text-lg font-semibold text-emerald-950">{{ __('ui.jobs.empty_title') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.jobs.empty_hint') }}</p>
    </div>
@else
    <div class="mt-6 grid gap-4">
        @foreach($jobs as $job)
            <a href="{{ route('jobs.show', $job->id) }}" class="card card-hover group flex items-center justify-between gap-4 p-5">
                <span>
                    <span class="block text-lg font-bold text-emerald-950 group-hover:underline">{{ $job->title }}</span>
                    <span class="mt-1 block text-sm text-stone-600">{{ $job->madrasah->displayName() }}@if($job->district) · {{ $job->district->displayName() }}@endif</span>
                    @if($job->deadline)
                        <span class="mt-2 inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900">{{ __('ui.jobs.deadline') }}: {{ $job->deadline->format('d/m/Y') }}</span>
                    @endif
                </span>
                <span class="shrink-0 text-emerald-700 transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $jobs->links() }}</div>
@endif
@endsection
