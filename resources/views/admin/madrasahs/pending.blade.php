@extends('layouts.admin')

@section('title', __('ui.admin.pending_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.pending_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.pending_title') }} ({{ \App\Support\Numbers::format($submissions->total()) }})</h1>
    <p class="page-sub">{{ __('ui.admin.pending_intro') }}</p>
</div>

{{-- Search + filters (GET, so results stay shareable). --}}
<form action="{{ route('admin.madrasahs.pending') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.filter_btn') }}</button>
        <a href="{{ route('admin.madrasahs.pending') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
    </div>
</form>

@if($submissions->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending_submissions')])
    </div>
@else
    <form id="bulk-form" action="{{ route('admin.madrasahs.bulk') }}" method="POST" class="mt-6">
        @csrf
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th scope="col"><span class="sr-only">{{ __('ui.admin.col_select') }}</span></th>
                        <th scope="col">{{ __('ui.admin.col_id') }}</th>
                        <th scope="col">{{ __('ui.admin.col_name') }}</th>
                        <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_type') }}</th>
                        <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_district') }}</th>
                        <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_submitted') }}</th>
                        <th scope="col">{{ __('ui.admin.col_status') }}</th>
                        <th scope="col">{{ __('ui.admin.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($submissions as $s)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $s->id }}" aria-label="{{ $s->name_bn ?? $s->name }}"></td>
                            <td class="text-stone-500">#{{ \App\Support\Numbers::format($s->id) }}</td>
                            <td>
                                <span class="font-semibold text-emerald-900">{{ $s->name_bn ?? $s->name }}</span>
                                @if($s->name_bn && $s->name)<span class="block text-xs text-stone-500">{{ $s->name }}</span>@endif
                                @if($s->submitter)<span class="mt-0.5 block text-xs text-stone-500">{{ __('ui.admin.submitted_by') }}: {{ $s->submitter->name }} ({{ $s->submitter->email }})</span>@endif
                                <span class="mt-0.5 block text-xs text-stone-500 md:hidden">{{ $s->type ? __('ui.types.'.$s->type) : '' }} · {{ $s->district?->displayName() ?? '' }}</span>
                            </td>
                            <td class="hidden md:table-cell"><span class="badge-type">{{ $s->type ? __('ui.types.'.$s->type) : '—' }}</span></td>
                            <td class="hidden md:table-cell">{{ $s->district?->displayName() ?? '—' }}</td>
                            <td class="hidden text-stone-500 lg:table-cell">{{ $s->created_at->format('d/m/Y') }}</td>
                            <td>@include('admin.partials.status-badge', ['status' => 'pending'])</td>
                            <td>
                                <span class="flex flex-wrap items-center gap-2">
                                    <button type="submit" form="approve-{{ $s->id }}" class="btn-primary btn-sm">{{ __('ui.common.approve') }}</button>
                                    <input type="text" form="reject-{{ $s->id }}" name="admin_notes" maxlength="1000"
                                           aria-label="{{ __('ui.admin.reject_reason_ph') }}" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="field w-36 px-2 py-1.5 text-sm">
                                    <button type="submit" form="reject-{{ $s->id }}" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <select name="action" class="field w-auto" aria-label="{{ __('ui.admin.bulk_choose') }}" required>
                <option value="">{{ __('ui.admin.bulk_choose') }}</option>
                <option value="approve">{{ __('ui.admin.bulk_approve') }}</option>
                <option value="reject">{{ __('ui.admin.bulk_reject') }}</option>
            </select>
            <input type="text" name="admin_notes" maxlength="1000" aria-label="{{ __('ui.admin.reject_reason_ph') }}" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="field w-56">
            <button type="submit" class="btn-outline btn-sm">{{ __('ui.admin.bulk_apply') }}</button>
        </div>
    </form>

    {{-- One hidden form per row (outside the bulk form — forms cannot
         nest). The visible buttons/inputs above submit these via the
         HTML form attribute. --}}
    @foreach($submissions as $s)
        <form id="approve-{{ $s->id }}" action="{{ route('admin.submissions.approve', $s) }}" method="POST" class="hidden">@csrf</form>
        <form id="reject-{{ $s->id }}" action="{{ route('admin.submissions.reject', $s) }}" method="POST" class="hidden">@csrf</form>
    @endforeach

    <div class="mt-4">{{ $submissions->links() }}</div>
@endif
@endsection
