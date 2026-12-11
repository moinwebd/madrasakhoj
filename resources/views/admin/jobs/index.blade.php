@extends('layouts.admin')

@section('title', __('ui.admin.jobs_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.jobs_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.jobs_title') }} ({{ \App\Support\Numbers::format($jobs->total()) }})</h1>
    <p class="page-sub">{{ __('ui.admin.jobs_intro') }}</p>
</div>

<form action="{{ route('admin.jobs.index') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label for="q" class="field-label">{{ __('ui.admin.search_job_ph') }}</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ui.admin.search_job_ph') }}" class="field">
        </div>
        <div>
            <label for="status" class="field-label">{{ __('ui.admin.filter_status') }}</label>
            <select id="status" name="status" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('ui.status.pending') }}</option>
                <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>{{ __('ui.status.approved') }}</option>
                <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>{{ __('ui.status.rejected') }}</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.filter_btn') }}</button>
            <a href="{{ route('admin.jobs.index') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
        </div>
    </div>
</form>

@if($jobs->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending_jobs')])
    </div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.admin.col_title') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_madrasah') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_category') }}</th>
                    <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_deadline') }}</th>
                    <th scope="col">{{ __('ui.admin.col_status') }}</th>
                    <th scope="col">{{ __('ui.admin.col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($jobs as $job)
                    <tr>
                        <td>
                            <span class="font-semibold text-emerald-900">{{ $job->title }}</span>
                            @if($job->creator)<span class="block text-xs text-stone-500">{{ $job->creator->name }}</span>@endif
                            @if($job->status === 'rejected' && $job->admin_notes)
                                <span class="mt-1 block text-xs text-stone-600"><span class="font-semibold">{{ __('ui.rep.rejected_reason') }}:</span> {{ $job->admin_notes }}</span>
                            @endif
                        </td>
                        <td class="hidden md:table-cell">{{ $job->madrasah?->displayName() ?? '—' }}</td>
                        <td class="hidden md:table-cell">{{ $job->category ? $job->categoryLabel() : '—' }}</td>
                        <td class="hidden text-stone-500 lg:table-cell">{{ $job->deadline?->format('d/m/Y') ?? '—' }}</td>
                        <td>@include('admin.partials.status-badge', ['status' => $job->status])</td>
                        <td>
                            @if($job->status === 'pending')
                                <span class="flex flex-wrap items-center gap-2">
                                    <form action="{{ route('admin.jobs.approve', $job) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.approve') }}</button>
                                    </form>
                                    <form action="{{ route('admin.jobs.reject', $job) }}" method="POST" class="inline-flex items-center gap-2">
                                        @csrf
                                        <input name="admin_notes" type="text" maxlength="1000" aria-label="{{ __('ui.admin.reject_reason_ph') }}" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="field py-1.5 text-sm">
                                        <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                    </form>
                                </span>
                            @else
                                <a href="{{ route('jobs.show', $job) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.admin.view') }}" title="{{ __('ui.admin.view') }}">@include('partials.icon', ['name' => 'eye'])</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $jobs->links() }}</div>
@endif
@endsection
