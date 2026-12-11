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
<div class="flex flex-wrap items-baseline justify-between gap-2">
    <h1 class="text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ __('ui.jobs.heading') }}</h1>
    <p class="text-sm text-stone-500">{{ trans_choice('ui.counts.found_jobs', $jobs->total(), ['count' => \App\Support\Numbers::format($jobs->total())]) }}</p>
</div>
<p class="page-sub">{{ __('ui.jobs.note') }}</p>

<form action="{{ route('jobs.index') }}" method="GET" class="card mt-5 p-4 sm:p-5" role="search">
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <label class="relative block sm:col-span-2">
            <span class="sr-only">{{ __('ui.jobs.search_placeholder') }}</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-emerald-700" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('ui.jobs.search_placeholder') }}" class="field pl-11">
        </label>
        <select id="filter-division" name="division" class="field" aria-label="{{ __('ui.listing.all_divisions') }}">
            <option value="">{{ __('ui.listing.all_divisions') }}</option>
            @foreach($divisions as $division)
                <option value="{{ $division->slug }}" @selected(request('division') === $division->slug)>{{ $division->displayName() }}</option>
            @endforeach
        </select>
        <select id="filter-district" name="district" class="field" data-cascade-parent="filter-division" aria-label="{{ __('ui.listing.all_districts') }}">
            <option value="">{{ __('ui.listing.all_districts') }}</option>
            @foreach($districts as $district)
                <option value="{{ $district->slug }}" data-parent="{{ $divisionSlugs[$district->division_id] }}" @selected(request('district') === $district->slug)>{{ $district->displayName() }}</option>
            @endforeach
        </select>
    </div>

    {{-- More filters: always visible on md+, collapsible on mobile. --}}
    <div class="filter-more mt-2 gap-2 sm:grid-cols-2 lg:grid-cols-4" data-filter-more>
        {{-- Upazila: all 503 render with data-parent (district slug);
            the cascade JS shows only the chosen district's, so the
            list also works when the district changes without a
            reload. The server still ignores a mismatched upazila. --}}
        <select id="filter-upazila" name="upazila" class="field" data-cascade-parent="filter-district" aria-label="{{ $selectedDistrict ? __('ui.listing.all_upazilas', ['district' => $selectedDistrict->displayName()]) : __('ui.listing.upazila_pick_district') }}">
            <option value="">{{ $selectedDistrict ? __('ui.listing.all_upazilas', ['district' => $selectedDistrict->displayName()]) : __('ui.listing.upazila_pick_district') }}</option>
            @foreach($upazilas as $upazila)
                <option value="{{ $upazila->slug }}" data-parent="{{ $districtSlugs[$upazila->district_id] }}" @selected(request('upazila') === $upazila->slug)>{{ $upazila->displayName() }}</option>
            @endforeach
        </select>
        <select name="category" class="field" aria-label="{{ __('ui.jobs.all_categories') }}">
            <option value="">{{ __('ui.jobs.all_categories') }}</option>
            @foreach($categories as $key)
                <option value="{{ $key }}" @selected(request('category') === $key)>{{ __('ui.job_categories.'.$key) }} ({{ \App\Support\Numbers::format($categoryCounts[$key] ?? 0) }})</option>
            @endforeach
        </select>
        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-stone-300 bg-white px-3.5 text-sm font-semibold">
            <input type="checkbox" name="has_salary" value="1" @checked(request()->boolean('has_salary')) class="h-4 w-4 accent-emerald-800"> {{ __('ui.jobs.has_salary') }}
        </label>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <button type="submit" class="btn-primary">{{ __('ui.listing.filter') }}</button>
        <a href="{{ route('jobs.index') }}" class="btn-outline btn-sm">{{ __('ui.listing.show_all') }}</a>
        <button type="button" data-filter-toggle aria-expanded="false" class="btn-outline btn-sm md:hidden">
            {{ __('ui.listing.more_filters') }}
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-4 w-4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
    </div>
</form>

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
                    <span class="block text-lg font-semibold text-emerald-950 group-hover:underline">{{ $job->title }}</span>
                    <span class="mt-1 block text-sm text-stone-600">{{ $job->madrasah->displayName() }}@if($job->district) · {{ $job->district->displayName() }}@endif</span>
                    <span class="mt-2 flex flex-wrap gap-1.5">
                        @if($job->categoryLabel())
                            <span class="inline-block rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-900">{{ $job->categoryLabel() }}</span>
                        @endif
                        @if($job->salary_min || $job->salary_max)
                            <span class="inline-block rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-bold text-stone-700">{{ __('ui.jobs.salary') }}: {{ $job->salary_min }}{{ $job->salary_max ? ' – ' . $job->salary_max : '' }}</span>
                        @endif
                        @if($job->deadline)
                            <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900">{{ __('ui.jobs.deadline') }}: {{ $job->deadline->format('d/m/Y') }}</span>
                        @endif
                        @if($job->isDeadlineSoon())
                            <span class="inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-900">{{ __('ui.jobs.deadline_soon') }}</span>
                        @endif
                    </span>
                </span>
                <span class="shrink-0 text-emerald-700 transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
            </a>
        @endforeach
    </div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @include('partials.results-range', ['paginator' => $jobs])
        <div>{{ $jobs->links() }}</div>
    </div>
@endif
@endsection
