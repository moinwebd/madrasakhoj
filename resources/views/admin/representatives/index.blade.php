@extends('layouts.admin')

@section('title', __('ui.admin.reps_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.reps_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.reps_title') }} ({{ \App\Support\Numbers::format($representatives->total()) }})</h1>
    <p class="page-sub">{{ __('ui.admin.reps_intro') }}</p>
</div>

<form action="{{ route('admin.representatives.index') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label for="q" class="field-label">{{ __('ui.admin.search_rep_ph') }}</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ui.admin.search_rep_ph') }}" class="field">
        </div>
        <div>
            <label for="status" class="field-label">{{ __('ui.admin.filter_status') }}</label>
            <select id="status" name="status" class="field">
                <option value="">{{ __('ui.admin.all') }}</option>
                <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>{{ __('ui.status.approved') }}</option>
                <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('ui.status.pending') }}</option>
                <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>{{ __('ui.status.rejected') }}</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.filter_btn') }}</button>
            <a href="{{ route('admin.representatives.index') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
        </div>
    </div>
</form>

@if($representatives->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_reps')])
    </div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.admin.col_rep') }}</th>
                    <th scope="col">{{ __('ui.admin.col_madrasah') }}</th>
                    <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_approved_by') }}</th>
                    <th scope="col">{{ __('ui.admin.col_status') }}</th>
                    <th scope="col">{{ __('ui.admin.col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($representatives as $rep)
                    <tr>
                        <td>
                            <span class="font-semibold text-emerald-900">{{ $rep->user?->name ?? '—' }}</span>
                            <span class="block text-xs text-stone-500">{{ $rep->user?->email ?? '—' }}</span>
                        </td>
                        <td>
                            @if($rep->madrasah)
                                <a href="{{ route('admin.madrasahs.show', $rep->madrasah) }}" class="font-semibold text-emerald-900 hover:underline">{{ $rep->madrasah->displayName() }}</a>
                            @else
                                <span class="text-stone-500">—</span>
                            @endif
                        </td>
                        <td class="hidden text-stone-500 lg:table-cell">{{ $rep->approvedBy?->name ?? '—' }}</td>
                        <td>@include('admin.partials.status-badge', ['status' => $rep->status])</td>
                        <td>
                            @if($rep->madrasah)
                                <form action="{{ route('admin.representatives.destroy', [$rep->madrasah, $rep]) }}" method="POST" class="inline" data-confirm="{{ __('ui.admin.rep_unlink_confirm', ['name' => $rep->user?->name ?? '']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-red-700 underline">{{ __('ui.admin.unlink') }}</button>
                                </form>
                            @else
                                <span class="text-sm text-stone-600">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $representatives->links() }}</div>
@endif
@endsection
