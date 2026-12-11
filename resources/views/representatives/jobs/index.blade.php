{{--
    Job circulars list for the rep's own madrasah, with submission
    and approval status. Editing an approved posting sends it back
    to pending (the controller enforces this).
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.jobs_list_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.jobs_list_heading'))
@section('rep_subtitle', __('ui.rep.jobs_list_intro'))

@section('rep_content')
<div class="mb-4">
    <a href="{{ route('rep.jobs.create', $madrasah) }}" class="btn-primary btn-sm">{{ __('ui.rep.new_job') }}</a>
</div>

@if($jobs->isEmpty())
    <p class="card p-4 text-sm text-stone-500">{{ __('ui.rep.no_jobs') }}</p>
@else
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.rep.jobs_col_title') }}</th>
                    <th scope="col">{{ __('ui.rep.jobs_col_status') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.rep.jobs_col_deadline') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.rep.jobs_col_created') }}</th>
                    <th scope="col">{{ __('ui.rep.jobs_col_actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($jobs as $job)
                    <tr>
                        <td>
                            <span class="font-semibold text-emerald-900">{{ $job->title }}</span>
                            @if($job->status === 'rejected' && $job->admin_notes)
                                <span class="block text-xs text-stone-600"><span class="font-semibold">{{ __('ui.rep.rejected_reason') }}:</span> {{ $job->admin_notes }}</span>
                            @endif
                        </td>
                        <td>
                            @if($job->status === 'approved')
                                <span class="badge-approved">{{ __('ui.status.approved') }}</span>
                            @elseif($job->status === 'rejected')
                                <span class="badge-rejected">{{ __('ui.status.rejected') }}</span>
                            @else
                                <span class="badge-pending">{{ __('ui.status.pending') }}</span>
                            @endif
                        </td>
                        <td class="hidden text-stone-500 md:table-cell">{{ $job->deadline?->format('d/m/Y') ?? '—' }}</td>
                        <td class="hidden text-stone-500 md:table-cell">{{ $job->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <span class="flex items-center gap-1">
                                @if($job->status === 'approved')
                                    <a href="{{ route('jobs.show', $job->id) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.rep.view_job') }}" title="{{ __('ui.rep.view_job') }}">@include('partials.icon', ['name' => 'eye'])</a>
                                @endif
                                <a href="{{ route('rep.jobs.edit', [$madrasah, $job]) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.common.edit') }}" title="{{ __('ui.common.edit') }}">@include('partials.icon', ['name' => 'edit'])</a>
                                <form action="{{ route('rep.jobs.destroy', [$madrasah, $job]) }}" method="POST" class="inline" data-confirm="{{ __('ui.rep.job_delete_confirm') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-700 hover:bg-red-50" aria-label="{{ __('ui.common.delete') }}" title="{{ __('ui.common.delete') }}">@include('partials.icon', ['name' => 'delete'])</button>
                                </form>
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $jobs->links() }}</div>
@endif
@endsection
