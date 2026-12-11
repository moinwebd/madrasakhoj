@extends('layouts.admin')

@section('title', __('ui.admin.madrasah_list_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.madrasah_list_title'))
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.madrasah_list_title') }} ({{ \App\Support\Numbers::format($madrasahs->total()) }})</h1>
        <p class="page-sub">{{ __('ui.admin.madrasah_list_intro') }}</p>
    </div>
</div>

{{-- Search + filters (GET, so results stay shareable). --}}
<form action="{{ route('admin.madrasahs.index') }}" method="GET" class="card mt-6 p-4">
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
            <label for="verified" class="field-label">{{ __('ui.admin.filter_status') }}</label>
            <select id="verified" name="verified" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                <option value="verified" @selected(($filters['verified'] ?? '') === 'verified')>{{ __('ui.common.verified') }}</option>
                <option value="unverified" @selected(($filters['verified'] ?? '') === 'unverified')>{{ __('ui.common.not_verified') }}</option>
            </select>
        </div>
    </div>
    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div>
            <label for="upazila" class="field-label">{{ __('ui.admin.filter_upazila') }}</label>
            <select id="upazila" name="upazila" class="field" data-cascade-parent="district">
                <option value="">{{ __('ui.admin.all') }}</option>
                @foreach($upazilas as $upazila)
                    <option value="{{ $upazila->id }}" data-parent="{{ $upazila->district_id }}" @selected((string) ($filters['upazila'] ?? '') === (string) $upazila->id)>{{ $upazila->displayName() }}</option>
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
        <a href="{{ route('admin.madrasahs.index') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
    </div>
</form>

@if($madrasahs->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_madrasahs_found')])
    </div>
@else
    <div class="mt-6">
        @include('admin.madrasahs.partials.madrasah-table', ['madrasahs' => $madrasahs, 'showVerify' => true])
    </div>
    <div class="mt-4">{{ $madrasahs->links() }}</div>
@endif
@endsection
