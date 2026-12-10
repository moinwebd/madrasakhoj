@extends('layouts.admin')

@section('title', __('ui.admin.reports_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.reports_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.reports_title') }} ({{ \App\Support\Numbers::format($reports->total()) }})</h1>
    <p class="page-sub">{{ __('ui.admin.reports_intro') }}</p>
</div>

<form action="{{ route('admin.madrasahs.reports') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="status" class="field-label">{{ __('ui.admin.filter_status') }}</label>
            <select id="status" name="status" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('ui.status.pending') }}</option>
                <option value="resolved" @selected(($filters['status'] ?? '') === 'resolved')>{{ __('ui.status.resolved') }}</option>
                <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>{{ __('ui.status.rejected') }}</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.filter_btn') }}</button>
            <a href="{{ route('admin.madrasahs.reports') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
        </div>
    </div>
</form>

@if($reports->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_reports')])
    </div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.admin.col_id') }}</th>
                    <th scope="col">{{ __('ui.admin.col_madrasah') }}</th>
                    <th scope="col">{{ __('ui.admin.col_reporter') }}</th>
                    <th scope="col">{{ __('ui.admin.col_message') }}</th>
                    <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_submitted') }}</th>
                    <th scope="col">{{ __('ui.admin.col_status') }}</th>
                    <th scope="col">{{ __('ui.admin.col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reports as $report)
                    <tr>
                        <td class="text-stone-500">#{{ \App\Support\Numbers::format($report->id) }}</td>
                        <td>
                            <a href="{{ route('admin.madrasahs.show', $report->madrasah) }}" class="font-semibold text-emerald-900 hover:underline">{{ $report->madrasah->displayName() }}</a>
                        </td>
                        <td>
                            <span class="font-semibold">{{ $report->name }}</span>
                            @if($report->contact)<span class="block text-xs text-stone-500">{{ $report->contact }}</span>@endif
                        </td>
                        <td class="text-sm">{{ $report->message }}</td>
                        <td class="hidden text-stone-500 lg:table-cell">{{ $report->created_at->format('d/m/Y') }}</td>
                        <td>@include('admin.partials.status-badge', ['status' => $report->status])</td>
                        <td>
                            @if($report->status === 'pending')
                                <span class="flex flex-wrap items-center gap-2">
                                    <form action="{{ route('admin.reports.resolve', $report) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.resolve') }}</button>
                                    </form>
                                    <form action="{{ route('admin.reports.reject', $report) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                    </form>
                                </span>
                            @else
                                <span class="text-sm text-stone-600">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
@endif

{{-- Rep correction requests — the other half of "reported information". --}}
<section class="card mt-8 p-5">
    <h2 class="section-title">{{ __('ui.admin.update_requests') }}</h2>
    <p class="page-sub">{{ __('ui.admin.reports_update_intro') }}</p>
    @if($updateRequests->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending')])
    @else
        <ul class="mt-3 space-y-3">
            @foreach($updateRequests as $ur)
                <li class="rounded-xl bg-stone-50 px-4 py-3 ring-1 ring-line">
                    <p class="font-semibold text-emerald-900">
                        {{ $ur->madrasah->displayName() }}
                        @include('admin.partials.status-badge', ['status' => $ur->status])
                    </p>
                    <p class="mt-1 text-sm text-stone-600">{{ $ur->user?->name }} · {{ $ur->created_at->format('d/m/Y H:i') }}</p>
                    <p class="mt-2"><a href="{{ route('admin.update-requests.index') }}" class="link text-sm">{{ __('ui.admin.view_update_requests') }}</a></p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
