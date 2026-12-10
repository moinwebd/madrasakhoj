@extends('layouts.representative')

{{-- One form for creating AND editing a job: $job is null on create. --}}
@section('title', $job ? __('ui.rep.job_edit') : __('ui.rep.job_new'))
@section('rep_title', $job ? __('ui.rep.job_edit') : __('ui.rep.job_new'))
@section('rep_subtitle', $job ? __('ui.rep.job_edit_intro', ['name' => $madrasah->displayName()]) : __('ui.rep.job_new_intro', ['name' => $madrasah->displayName()]))
@section('rep_content')
<p class="mb-4"><a href="{{ route('rep.jobs.index', $madrasah) }}" class="link">← {{ __('ui.rep.jobs_list_heading') }}</a></p>

<form action="{{ $job ? route('rep.jobs.update', [$madrasah, $job]) : route('rep.jobs.store', $madrasah) }}" method="POST" class="mt-6 space-y-4 card p-4">
    @csrf
    @if($job) @method('PUT') @endif
    <div>
        <label for="j-title" class="field-label">{{ __('ui.rep.job_title') }} *</label>
        <input id="j-title" type="text" name="title" value="{{ old('title', $job?->title) }}" required maxlength="255" class="field">
        @error('title')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="j-category" class="field-label">{{ __('ui.rep.job_category') }}</label>
        <select id="j-category" name="category" class="field">
            <option value="">{{ __('ui.common.choose') }}</option>
            @foreach(\App\Models\Job::categoriesForType($madrasah->type) as $key)
                <option value="{{ $key }}" @selected(old('category', $job?->category) === $key)>{{ __('ui.job_categories.'.$key) }}</option>
            @endforeach
        </select>
        @error('category')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="j-type" class="field-label">{{ __('ui.rep.job_type') }}</label>
        <input id="j-type" type="text" name="type" value="{{ old('type', $job?->type) }}" maxlength="100" placeholder="{{ __('ui.rep.job_type_hint') }}" class="field">
        @error('type')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="j-description" class="field-label">{{ __('ui.rep.job_description') }}</label>
        {{-- Rich-text editor (Moin, 10 Dec 2026): bold / italic /
             underline / lists / link only — no image button, no image
             upload, no image paste. The toolbar + editable area are
             hidden until the bundled JS enhances them; without JS the
             plain textarea below stays usable. The textarea is the
             field that is actually submitted — the JS copies the
             editor HTML into it on submit. --}}
        <div data-job-editor hidden>
            <div class="editor-toolbar" role="toolbar" aria-label="{{ __('ui.jobs.editor_toolbar') }}">
                <button type="button" class="editor-button" data-editor-command="bold" aria-label="{{ __('ui.jobs.editor_bold') }}" title="{{ __('ui.jobs.editor_bold') }}"><b>B</b></button>
                <button type="button" class="editor-button" data-editor-command="italic" aria-label="{{ __('ui.jobs.editor_italic') }}" title="{{ __('ui.jobs.editor_italic') }}"><i>I</i></button>
                <button type="button" class="editor-button" data-editor-command="underline" aria-label="{{ __('ui.jobs.editor_underline') }}" title="{{ __('ui.jobs.editor_underline') }}"><u>U</u></button>
                <button type="button" class="editor-button" data-editor-command="insertUnorderedList" aria-label="{{ __('ui.jobs.editor_bullet_list') }}" title="{{ __('ui.jobs.editor_bullet_list') }}">•</button>
                <button type="button" class="editor-button" data-editor-command="insertOrderedList" aria-label="{{ __('ui.jobs.editor_numbered_list') }}" title="{{ __('ui.jobs.editor_numbered_list') }}">1.</button>
                <button type="button" class="editor-button" data-editor-command="createLink" data-editor-link-prompt="{{ __('ui.jobs.editor_link_prompt') }}" aria-label="{{ __('ui.jobs.editor_link') }}" title="{{ __('ui.jobs.editor_link') }}">{{ __('ui.jobs.editor_link') }}</button>
            </div>
            <div class="editor-body field" contenteditable="true" data-editor-body aria-label="{{ __('ui.rep.job_description') }}"></div>
        </div>
        <textarea id="j-description" name="description" rows="5" maxlength="10000" class="field" data-editor-textarea>{{ old('description', $job?->description) }}</textarea>
        <p class="field-hint">{{ __('ui.jobs.editor_hint') }}</p>
        @error('description')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="j-qualification" class="field-label">{{ __('ui.rep.job_qualification') }}</label>
            <input id="j-qualification" type="text" name="qualification" value="{{ old('qualification', $job?->qualification) }}" maxlength="500" placeholder="{{ __('ui.rep.job_qualification_hint') }}" class="field">
            @error('qualification')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="j-gender" class="field-label">{{ __('ui.rep.job_gender_requirement') }}</label>
            <select id="j-gender" name="gender_requirement" class="field">
                <option value="">{{ __('ui.common.choose') }}</option>
                @foreach(\App\Models\Job::GENDER_REQUIREMENTS as $key)
                    <option value="{{ $key }}" @selected(old('gender_requirement', $job?->gender_requirement) === $key)>{{ __('ui.job_genders.'.$key) }}</option>
                @endforeach
            </select>
            @error('gender_requirement')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="j-vacancies" class="field-label">{{ __('ui.rep.job_vacancies') }}</label>
            <input id="j-vacancies" type="number" name="vacancies" value="{{ old('vacancies', $job?->vacancies) }}" min="1" max="10000" class="field">
            @error('vacancies')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="j-deadline" class="field-label">{{ __('ui.rep.job_deadline') }}</label>
            <input id="j-deadline" type="date" name="deadline" value="{{ old('deadline', $job?->deadline?->format('Y-m-d')) }}" class="field">
            @error('deadline')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="j-salary-min" class="field-label">{{ __('ui.rep.job_salary_min') }}</label>
            <input id="j-salary-min" type="text" name="salary_min" value="{{ old('salary_min', $job?->salary_min) }}" maxlength="100" class="field">
            @error('salary_min')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="j-salary-max" class="field-label">{{ __('ui.rep.job_salary_max') }}</label>
            <input id="j-salary-max" type="text" name="salary_max" value="{{ old('salary_max', $job?->salary_max) }}" maxlength="100" class="field">
            @error('salary_max')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="field-hint">{{ __('ui.rep.job_salary_hint') }}</p>
    <div>
        <label for="j-contact" class="field-label">{{ __('ui.rep.job_contact') }}</label>
        <input id="j-contact" type="text" name="contact" value="{{ old('contact', $job?->contact) }}" maxlength="255" placeholder="{{ __('ui.rep.job_contact_hint') }}" class="field">
        @error('contact')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 font-semibold text-white">{{ $job ? __('ui.rep.job_update') : __('ui.rep.job_submit') }}</button>
</form>
@endsection
