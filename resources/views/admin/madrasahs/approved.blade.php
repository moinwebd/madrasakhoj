@extends('layouts.admin')

@section('title', __('ui.admin.approved_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.approved_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.approved_title') }} ({{ \App\Support\Numbers::format($madrasahs->total()) }})</h1>
    <p class="page-sub">{{ __('ui.admin.approved_intro') }}</p>
</div>

{{-- Search + filters (GET, so results stay shareable). --}}
<form action="{{ route('admin.madrasahs.approved') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2">
            <label for="q" class="field-label">{{ __('ui.admin.search_name_ph') }}</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ui.admin.search_name_ph') }}" class="field">
        </div>
        <div>
            <label for="type" class="field-label">{{ __('ui.admin.filter_type') }}</label>
            <select id="type" name="type" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                @foreach(\App\Models\Madrasah::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ __('ui.types.'.$key) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="division" class="field-label">{{ __('ui.admin.filter_division') }}</label>
            <select id="division" name="division" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                @foreach($divisions as $division)
                    <option value="{{ $division->id }}" @selected((string) ($filters['division'] ?? '') === (string) $division->id)>{{ $division->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="district" class="field-label">{{ __('ui.admin.filter_district') }}</label>
            <select id="district" name="district" class="field" data-cascade-parent="division">
                <option value="">{{ __('ui.admin.all') }}</option>
                @foreach($districts as $district)
                    <option value="{{ $district->id }}" data-parent="{{ $district->division_id }}" @selected((string) ($filters['district'] ?? '') === (string) $district->id)>{{ $district->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="sort" class="field-label">{{ __('ui.admin.sort_by') }}</label>
            <select id="sort" name="sort" class="field">
                <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('ui.admin.sort_newest') }}</option>
                <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>{{ __('ui.admin.sort_oldest') }}</option>
                <option value="name_asc" @selected(($filters['sort'] ?? '') === 'name_asc')>{{ __('ui.admin.sort_name_asc') }}</option>
                <option value="name_desc" @selected(($filters['sort'] ?? '') === 'name_desc')>{{ __('ui.admin.sort_name_desc') }}</option>
            </select>
        </div>
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.filter_btn') }}</button>
        <a href="{{ route('admin.madrasahs.approved') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
    </div>
</form>

@if($madrasahs->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_madrasahs_found')])
    </div>
@else
    <div class="mt-6">
        @include('admin.madrasahs.partials.madrasah-table', ['madrasahs' => $madrasahs, 'showVerify' => false])
    </div>
    <div class="mt-4">{{ $madrasahs->links() }}</div>
@endif
@endsection
