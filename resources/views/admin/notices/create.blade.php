@extends('layouts.admin')

@section('title', __('ui.admin.notice_new_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.notice_new_title'))
@section('content')
<section class="card mx-auto max-w-2xl p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.notice_new_title') }}</h1>

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.notices.store') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="title" class="field-label">{{ __('ui.admin.notice_title_label') }} *</label>
            <input id="title" type="text" name="title" value="{{ old('title') }}" required maxlength="255"
                   class="field">
        </div>
        <div>
            <label for="body" class="field-label">{{ __('ui.admin.notice_body_label') }} *</label>
            <textarea id="body" name="body" rows="6" required maxlength="5000"
                      class="field">{{ old('body') }}</textarea>
        </div>
        <div>
            <label for="madrasah_id" class="field-label">{{ __('ui.admin.notice_madrasah_label') }}</label>
            <select id="madrasah_id" name="madrasah_id" class="field">
                <option value="">{{ __('ui.admin.notice_general') }}</option>
                @foreach($madrasahs as $m)
                    <option value="{{ $m->id }}" @selected((string) old('madrasah_id') === (string) $m->id)>{{ $m->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="publish_date" class="field-label">{{ __('ui.admin.notice_publish_date') }}</label>
                <input id="publish_date" type="date" name="publish_date" value="{{ old('publish_date') }}"
                       class="field">
            </div>
            <div>
                <label for="status" class="field-label">{{ __('ui.admin.notice_status') }} *</label>
                <select id="status" name="status" required class="field">
                    <option value="draft" @selected(old('status', 'draft') === 'draft')>{{ __('ui.admin.notice_status_draft') }}</option>
                    <option value="published" @selected(old('status') === 'published')>{{ __('ui.admin.notice_status_published') }}</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn-primary">{{ __('ui.common.save') }}</button>
    </form>
</section>
@endsection
