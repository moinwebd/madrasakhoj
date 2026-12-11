@extends('layouts.admin')

@section('title', __('ui.admin.notices_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.notices_title'))
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.notices_title') }} ({{ \App\Support\Numbers::format($notices->total()) }})</h1>
        <p class="page-sub">{{ __('ui.admin.notices_intro') }}</p>
    </div>
    <a href="{{ route('admin.notices.create') }}" class="btn-primary btn-sm">{{ __('ui.admin.new_notice') }}</a>
</div>

<form action="{{ route('admin.notices.index') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="status" class="field-label">{{ __('ui.admin.filter_status') }}</label>
            <select id="status" name="status" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>{{ __('ui.common.draft') }}</option>
                <option value="published" @selected(($filters['status'] ?? '') === 'published')>{{ __('ui.common.published') }}</option>
                <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>{{ __('ui.common.rejected') }}</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.filter_btn') }}</button>
            <a href="{{ route('admin.notices.index') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
        </div>
    </div>
</form>

@if($notices->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_notices')])
    </div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.admin.col_title') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_madrasah') }}</th>
                    <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_date') }}</th>
                    <th scope="col">{{ __('ui.admin.col_status') }}</th>
                    <th scope="col">{{ __('ui.admin.col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($notices as $notice)
                    <tr>
                        <td>
                            <span class="font-semibold text-emerald-900">{{ $notice->title }}</span>
                            <span class="block text-xs text-stone-500 md:hidden">{{ $notice->madrasah?->displayName() ?? __('ui.admin.notice_general') }}</span>
                            @if($notice->status === 'rejected' && $notice->admin_notes)
                                <span class="mt-1 block text-xs text-stone-600"><span class="font-semibold">{{ __('ui.rep.rejected_reason') }}:</span> {{ $notice->admin_notes }}</span>
                            @endif
                        </td>
                        <td class="hidden md:table-cell">{{ $notice->madrasah?->displayName() ?? __('ui.admin.notice_general') }}</td>
                        <td class="hidden text-stone-500 lg:table-cell">{{ $notice->publish_date?->format('d/m/Y') ?? $notice->created_at->format('d/m/Y') }}</td>
                        <td>@include('admin.partials.status-badge', ['status' => $notice->status])</td>
                        <td>
                            @if($notice->status !== 'published')
                                <span class="flex flex-wrap items-center gap-2">
                                    <form action="{{ route('admin.notices.publish', $notice) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.publish') }}</button>
                                    </form>
                                    <form action="{{ route('admin.notices.reject', $notice) }}" method="POST" class="inline-flex items-center gap-2">
                                        @csrf
                                        <input name="admin_notes" type="text" maxlength="1000" aria-label="{{ __('ui.admin.reject_reason_ph') }}" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="field py-1.5 text-sm">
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
    <div class="mt-4">{{ $notices->links() }}</div>
@endif
@endsection
