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
    <ul class="space-y-2">
        @foreach($jobs as $job)
            <li class="card px-4 py-3 text-sm">
                <span class="font-semibold text-emerald-950">{{ $job->title }}</span>
                <span class="ml-1">
                    @if($job->status === 'approved')
                        <span class="badge-approved">{{ __('ui.status.approved') }}</span>
                    @elseif($job->status === 'rejected')
                        <span class="badge-rejected">{{ __('ui.status.rejected') }}</span>
                    @else
                        <span class="badge-pending">{{ __('ui.status.pending') }}</span>
                    @endif
                </span>
                <span class="block text-xs text-stone-500">
                    {{ $job->created_at->format('d/m/Y H:i') }}
                    @if($job->deadline)
                        · {{ __('ui.jobs.deadline') }}: {{ $job->deadline->format('d/m/Y') }}
                    @endif
                </span>
                @if($job->status === 'approved')
                    <a href="{{ route('jobs.show', $job->id) }}" class="link">· {{ __('ui.rep.view_job') }}</a>
                @endif
                <span class="mt-1 inline-flex items-center gap-2">
                    <a href="{{ route('rep.jobs.edit', [$madrasah, $job]) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.common.edit') }}" title="{{ __('ui.common.edit') }}">@include('partials.icon', ['name' => 'edit'])</a>
                    <form action="{{ route('rep.jobs.destroy', [$madrasah, $job]) }}" method="POST" class="inline" data-confirm="{{ __('ui.rep.job_delete_confirm') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-700 hover:bg-red-50" aria-label="{{ __('ui.common.delete') }}" title="{{ __('ui.common.delete') }}">@include('partials.icon', ['name' => 'delete'])</button>
                    </form>
                </span>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $jobs->links() }}</div>
@endif
@endsection
