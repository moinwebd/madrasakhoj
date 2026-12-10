@extends('layouts.admin')

@section('title', __('ui.admin.madrasah_list_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.madrasah_list_title'))
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.madrasah_list_title') }} ({{ \App\Support\Numbers::format($madrasahs->total()) }})</h1>
        <p class="page-sub">{{ __('ui.admin.madrasah_list_intro') }}</p>
    </div>
</div>

{{-- Search + filters (GET, so results stay shareable). --}}
<form action="{{ route('admin.madrasahs.index') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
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
            <label for="district" class="field-label">{{ __('ui.admin.filter_district') }}</label>
            <select id="district" name="district" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                @foreach($districts as $district)
                    <option value="{{ $district->id }}" @selected((string) ($filters['district'] ?? '') === (string) $district->id)>{{ $district->displayName() }}</option>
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
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th>{{ __('ui.admin.col_name') }}</th>
                    <th class="hidden md:table-cell">{{ __('ui.admin.col_type') }}</th>
                    <th class="hidden md:table-cell">{{ __('ui.admin.col_district') }}</th>
                    <th>{{ __('ui.admin.col_status') }}</th>
                    <th class="hidden lg:table-cell">{{ __('ui.admin.col_updated') }}</th>
                    <th>{{ __('ui.admin.col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($madrasahs as $m)
                    <tr>
                        <td>
                            <a href="{{ route('admin.madrasahs.show', $m) }}" class="font-semibold text-emerald-900 hover:underline">{{ $m->displayName() }}</a>
                            <span class="mt-0.5 block text-xs text-stone-500 md:hidden">{{ $m->typeLabel() }} · {{ $m->district?->displayName() ?? '' }}</span>
                        </td>
                        <td class="hidden md:table-cell"><span class="badge-type">{{ $m->typeLabel() }}</span></td>
                        <td class="hidden md:table-cell">{{ $m->district?->displayName() ?? '—' }}</td>
                        <td>
                            @if($m->verified)
                                <span class="badge-verified">{{ __('ui.common.verified') }}</span>
                            @else
                                <span class="badge-pending">{{ __('ui.common.not_verified') }}</span>
                            @endif
                        </td>
                        <td class="hidden text-stone-500 lg:table-cell">{{ $m->updated_at->format('d/m/Y') }}</td>
                        <td>
                            <span class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.madrasahs.show', $m) }}" class="link text-sm">{{ __('ui.admin.view') }}</a>
                                @if($m->verified)
                                    <form action="{{ route('admin.madrasahs.unverify', $m) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-sm font-semibold text-red-700 underline">{{ __('ui.common.unverify') }}</button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.madrasahs.verify', $m) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-sm font-semibold text-emerald-800 underline">{{ __('ui.common.verify') }}</button>
                                    </form>
                                @endif
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $madrasahs->links() }}</div>
@endif
@endsection
