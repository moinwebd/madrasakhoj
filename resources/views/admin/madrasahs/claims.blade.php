@extends('layouts.admin')

@section('title', __('ui.admin.claims_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.claims_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.claims_title') }} ({{ \App\Support\Numbers::format($submissions->total()) }})</h1>
    <p class="page-sub">{{ __('ui.admin.claims_intro') }}</p>
</div>

<form action="{{ route('admin.madrasahs.claims') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2">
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
            <a href="{{ route('admin.madrasahs.claims') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
        </div>
    </div>
</form>

@if($submissions->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_claims')])
    </div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.admin.col_id') }}</th>
                    <th scope="col">{{ __('ui.admin.col_madrasah') }}</th>
                    <th scope="col">{{ __('ui.admin.col_claimant') }}</th>
                    <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_submitted') }}</th>
                    <th scope="col">{{ __('ui.admin.col_status') }}</th>
                    <th scope="col">{{ __('ui.admin.col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($submissions as $s)
                    <tr>
                        <td class="text-stone-500">#{{ \App\Support\Numbers::format($s->id) }}</td>
                        <td>
                            @if($s->madrasah)
                                <a href="{{ route('admin.madrasahs.show', $s->madrasah) }}" class="font-semibold text-emerald-900 hover:underline">{{ $s->madrasah->displayName() }}</a>
                            @else
                                <span class="text-stone-500">—</span>
                            @endif
                            @if($s->relation)<span class="block text-xs text-stone-500">{{ $s->relation }}</span>@endif
                        </td>
                        <td>
                            <span class="font-semibold">{{ $s->claimant_name }}</span>
                            <span class="block text-xs text-stone-500">{{ $s->claimant_phone ?? $s->claimant_email }}</span>
                            @if($s->submitter)<span class="block text-xs text-stone-500">{{ __('ui.admin.submitted_by') }}: {{ $s->submitter->email }}</span>@endif
                            @if($s->message)<span class="mt-1 block text-xs text-stone-600">{{ $s->message }}</span>@endif
                        </td>
                        <td class="hidden text-stone-500 lg:table-cell">{{ $s->created_at->format('d/m/Y') }}</td>
                        <td>@include('admin.partials.status-badge', ['status' => $s->status])</td>
                        <td>
                            @if($s->status === 'pending')
                                <span class="flex flex-wrap items-center gap-2">
                                    <form action="{{ route('admin.submissions.approve', $s) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.approve') }}</button>
                                    </form>
                                    <form action="{{ route('admin.submissions.reject', $s) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                                    </form>
                                </span>
                            @else
                                <span class="flex flex-wrap items-center gap-2">
                                    @if($s->claimAcceptUrl())
                                        <input type="text" readonly value="{{ $s->claimAcceptUrl() }}" class="field w-56 text-xs" onclick="this.select()" aria-label="{{ __('ui.claim.accept_link_label') }}">
                                    @endif
                                    <form action="{{ route('admin.madrasahs.claims.destroy', $s) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('ui.flash.claim_deleted') }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.delete') }}</button>
                                    </form>
                                </span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $submissions->links() }}</div>
@endif
@endsection
