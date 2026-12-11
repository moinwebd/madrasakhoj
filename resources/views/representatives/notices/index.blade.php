{{--
    Notices list for the rep's own madrasah. Drafts can be edited /
    deleted; published notices cannot be changed directly (the
    controller enforces this) — the rep writes a new draft instead.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.notices_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.notices_heading'))
@section('rep_subtitle', __('ui.rep.notices_intro'))

@section('rep_content')
<div class="mb-4">
    <a href="{{ route('rep.notices.create', $madrasah) }}" class="btn-primary btn-sm">{{ __('ui.rep.new_notice') }}</a>
</div>

@if($notices->isEmpty())
    <p class="card p-4 text-sm text-stone-500">{{ __('ui.rep.no_notices') }}</p>
@else
    <ul class="space-y-2">
        @foreach($notices as $notice)
            <li class="card px-4 py-3 text-sm">
                <a href="{{ route('rep.notices.show', [$madrasah, $notice]) }}" class="font-semibold text-emerald-900 hover:underline">{{ $notice->title }}</a>
                <span class="ml-1">
                    @if($notice->status === 'published')
                        <span class="badge-approved">{{ __('ui.status.published') }}</span>
                    @elseif($notice->status === 'rejected')
                        <span class="badge-rejected">{{ __('ui.status.rejected') }}</span>
                    @else
                        <span class="badge-pending">{{ __('ui.status.draft') }}</span>
                    @endif
                </span>
                <span class="block text-xs text-stone-500">{{ $notice->created_at->format('d/m/Y H:i') }}</span>
                @if($notice->status === 'rejected' && $notice->admin_notes)
                    <span class="block text-xs text-stone-600"><span class="font-semibold">{{ __('ui.rep.rejected_reason') }}:</span> {{ $notice->admin_notes }}</span>
                @endif
                @if($notice->status === 'draft')
                    <span class="mt-1 inline-flex items-center gap-2">
                        <a href="{{ route('rep.notices.edit', [$madrasah, $notice]) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.common.edit') }}" title="{{ __('ui.common.edit') }}">@include('partials.icon', ['name' => 'edit'])</a>
                        <form action="{{ route('rep.notices.destroy', [$madrasah, $notice]) }}" method="POST" class="inline" data-confirm="{{ __('ui.rep.notice_delete_confirm') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-700 hover:bg-red-50" aria-label="{{ __('ui.common.delete') }}" title="{{ __('ui.common.delete') }}">@include('partials.icon', ['name' => 'delete'])</button>
                        </form>
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $notices->links() }}</div>
@endif
@endsection
