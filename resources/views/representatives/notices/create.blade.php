@extends('layouts.representative')

{{-- One form for creating AND editing a notice: $notice is null on create. --}}
{{-- Only DRAFT notices can be edited (the controller enforces this). --}}
@section('title', $notice ? __('ui.rep.notice_edit') : __('ui.rep.notice_new'))
@section('rep_title', $notice ? __('ui.rep.notice_edit') : __('ui.rep.notice_new'))
@section('rep_subtitle', $notice ? __('ui.rep.notice_edit_intro', ['name' => $madrasah->displayName()]) : __('ui.rep.notice_new_intro', ['name' => $madrasah->displayName()]))
@section('rep_content')
<p class="mb-4"><a href="{{ route('rep.notices.index', $madrasah) }}" class="link">← {{ __('ui.rep.notices_heading') }}</a></p>

<form action="{{ $notice ? route('rep.notices.update', [$madrasah, $notice]) : route('rep.notices.store', $madrasah) }}" method="POST" class="mt-6 space-y-4 card p-4">
    @csrf
    @if($notice) @method('PUT') @endif
    <div>
        <label for="n-title" class="field-label">{{ __('ui.rep.notice_title') }} *</label>
        <input id="n-title" type="text" name="title" value="{{ old('title', $notice?->title) }}" required maxlength="255" class="field">
        @error('title')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="n-body" class="field-label">{{ __('ui.rep.notice_body') }} *</label>
        <textarea id="n-body" name="body" rows="5" required maxlength="5000" class="field">{{ old('body', $notice?->body) }}</textarea>
        @error('body')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="n-date" class="field-label">{{ __('ui.rep.publish_date') }}</label>
        <input id="n-date" type="date" name="publish_date" value="{{ old('publish_date', $notice?->publish_date?->format('Y-m-d')) }}" class="field">
        @error('publish_date')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 font-semibold text-white">{{ $notice ? __('ui.rep.notice_update') : __('ui.rep.submit_draft') }}</button>
</form>
@endsection
