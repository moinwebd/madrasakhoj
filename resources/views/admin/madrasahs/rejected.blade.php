@extends('layouts.admin')

@section('title', __('ui.admin.rejected_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.rejected_title'))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.rejected_title') }} ({{ \App\Support\Numbers::format($submissions->total()) }})</h1>
    <p class="page-sub">{{ __('ui.admin.rejected_intro') }}</p>
</div>

<form action="{{ route('admin.madrasahs.rejected') }}" method="GET" class="card mt-6 p-4">
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="q" class="field-label">{{ __('ui.admin.search_name_ph') }}</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ui.admin.search_name_ph') }}" class="field">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.filter_btn') }}</button>
            <a href="{{ route('admin.madrasahs.rejected') }}" class="btn-outline btn-sm">{{ __('ui.admin.clear_filters') }}</a>
        </div>
    </div>
</form>

@if($submissions->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_rejected')])
    </div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.admin.col_id') }}</th>
                    <th scope="col">{{ __('ui.admin.col_name') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_type') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_district') }}</th>
                    <th scope="col">{{ __('ui.admin.col_reason') }}</th>
                    <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_decided') }}</th>
                    <th scope="col">{{ __('ui.admin.col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($submissions as $s)
                    <tr>
                        <td class="text-stone-500">#{{ \App\Support\Numbers::format($s->id) }}</td>
                        <td>
                            <span class="font-semibold text-emerald-900">{{ $s->name_bn ?? $s->name }}</span>
                            @if($s->submitter)<span class="mt-0.5 block text-xs text-stone-500">{{ __('ui.admin.submitted_by') }}: {{ $s->submitter->name }} ({{ $s->submitter->email }})</span>@endif
                        </td>
                        <td class="hidden md:table-cell"><span class="badge-type">{{ $s->type ? __('ui.types.'.$s->type) : '—' }}</span></td>
                        <td class="hidden md:table-cell">{{ $s->district?->displayName() ?? '—' }}</td>
                        <td>
                            @if($s->admin_notes)
                                <span class="text-sm">{{ $s->admin_notes }}</span>
                            @else
                                <span class="text-sm text-stone-600">—</span>
                            @endif
                        </td>
                        <td class="hidden text-stone-500 lg:table-cell">{{ $s->reviewed_at?->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            <form action="{{ route('admin.submissions.destroy', $s) }}" method="POST" class="inline" data-confirm="{{ __('ui.admin.submission_delete_confirm') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-700 hover:bg-red-50" aria-label="{{ __('ui.common.delete') }}" title="{{ __('ui.common.delete') }}">@include('partials.icon', ['name' => 'delete'])</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $submissions->links() }}</div>
@endif
@endsection
