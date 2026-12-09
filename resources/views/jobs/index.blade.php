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
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.jobs.heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.jobs.note') }}</p>

@if($jobs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">{{ __('ui.jobs.empty_title') }}</p>
        <p class="mt-1 text-sm text-stone-500">{{ __('ui.jobs.empty_hint') }}</p>
    </div>
@else
    <div class="mt-6 grid gap-4">
        @foreach($jobs as $job)
            <a href="{{ route('jobs.show', $job->id) }}" class="block rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                <h2 class="text-lg font-bold text-emerald-950">{{ $job->title }}</h2>
                <p class="mt-1 text-sm text-stone-600">{{ $job->madrasah->displayName() }}@if($job->district) · {{ $job->district->displayName() }}@endif</p>
                <p class="mt-1 text-sm text-stone-500">
                    @if($job->deadline) {{ __('ui.jobs.deadline') }}: {{ $job->deadline->format('d/m/Y') }} @endif
                </p>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $jobs->links() }}</div>
@endif
@endsection
