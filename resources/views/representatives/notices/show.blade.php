{{--
    Notice detail for the rep's own madrasah (any status — the rep
    can read their published notices here too).
--}}
@extends('layouts.representative')

@section('title', $notice->title . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.notice_detail'))
@section('rep_subtitle', $madrasah->displayName())

@section('rep_content')
<p class="mb-4"><a href="{{ route('rep.notices.index', $madrasah) }}" class="link">← {{ __('ui.rep.notices_heading') }}</a></p>

<div class="card p-4">
    <h2 class="text-lg font-semibold text-emerald-950">{{ $notice->title }}</h2>
    <p class="mt-1 text-sm text-stone-500">
        {{ $notice->created_at->format('d/m/Y H:i') }}
        @if($notice->publish_date)
            · {{ __('ui.rep.publish_date') }}: {{ $notice->publish_date->format('d/m/Y') }}
        @endif
    </p>
    <p class="mt-2">
        @if($notice->status === 'published')
            <span class="badge-approved">{{ __('ui.status.published') }}</span>
        @elseif($notice->status === 'rejected')
            <span class="badge-rejected">{{ __('ui.status.rejected') }}</span>
        @else
            <span class="badge-pending">{{ __('ui.status.draft') }}</span>
        @endif
    </p>
    <p class="mt-3 text-sm whitespace-pre-line leading-relaxed text-stone-700">{{ $notice->body }}</p>
    @if($notice->status === 'rejected' && $notice->admin_notes)
        <p class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-900"><span class="font-semibold">{{ __('ui.rep.rejected_reason') }}:</span> {{ $notice->admin_notes }}</p>
    @endif
    @if($notice->status === 'draft')
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('rep.notices.edit', [$madrasah, $notice]) }}" class="btn-primary btn-sm" aria-label="{{ __('ui.common.edit') }}" title="{{ __('ui.common.edit') }}">@include('partials.icon', ['name' => 'edit'])</a>
            <form action="{{ route('rep.notices.destroy', [$madrasah, $notice]) }}" method="POST" class="inline" data-confirm="{{ __('ui.rep.notice_delete_confirm') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm" aria-label="{{ __('ui.common.delete') }}" title="{{ __('ui.common.delete') }}">@include('partials.icon', ['name' => 'delete'])</button>
            </form>
        </div>
    @endif
</div>
@endsection
