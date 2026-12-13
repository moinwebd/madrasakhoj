@extends('layouts.admin')

@section('title', __('ui.admin.blog_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.blog_title'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ $post->exists ? __('ui.admin.edit_post') : __('ui.admin.new_post') }}</h1>
<p class="page-sub">{{ __('ui.admin.blog_form_hint') }}</p>

@if($errors->any())
    <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-800/20">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif

<form action="{{ $post->exists ? route('admin.blog.update', $post) : route('admin.blog.store') }}" method="POST" class="card mt-6 space-y-4 p-5">
    @csrf
    @if($post->exists) @method('PUT') @endif
    <div>
        <label for="title" class="field-label">{{ __('ui.admin.post_title') }}</label>
        <input id="title" name="title" class="field" maxlength="200" required value="{{ old('title', $post->title) }}">
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="slug" class="field-label">{{ __('ui.admin.post_slug') }}</label>
            <input id="slug" name="slug" class="field" maxlength="200" pattern="[a-z0-9-]*" value="{{ old('slug', $post->slug) }}" placeholder="madrasa-vorti-guide">
        </div>
        <div>
            <label for="status" class="field-label">{{ __('ui.admin.filter_status') }}</label>
            <select id="status" name="status" class="field">
                <option value="draft" @selected(old('status', $post->status) === 'draft')>{{ __('ui.common.draft') }}</option>
                <option value="published" @selected(old('status', $post->status) === 'published')>{{ __('ui.common.published') }}</option>
            </select>
        </div>
    </div>
    <div>
        <label for="excerpt" class="field-label">{{ __('ui.admin.post_excerpt') }}</label>
        <textarea id="excerpt" name="excerpt" class="field" rows="2" maxlength="500">{{ old('excerpt', $post->excerpt) }}</textarea>
    </div>
    <div>
        <label for="body" class="field-label">{{ __('ui.admin.post_body') }}</label>
        <div data-blog-editor hidden>
            <div class="editor-toolbar" role="toolbar" aria-label="{{ __('ui.jobs.editor_toolbar') }}">
                <button type="button" class="editor-button" data-editor-command="format:h2" title="{{ __('ui.jobs.editor_heading') }}"><b>H2</b></button>
                <button type="button" class="editor-button" data-editor-command="format:h3" title="{{ __('ui.jobs.editor_subheading') }}"><b>H3</b></button>
                <button type="button" class="editor-button" data-editor-command="format:p" title="{{ __('ui.jobs.editor_paragraph') }}">¶</button>
                <button type="button" class="editor-button" data-editor-command="bold" title="{{ __('ui.jobs.editor_bold') }}"><b>B</b></button>
                <button type="button" class="editor-button" data-editor-command="italic" title="{{ __('ui.jobs.editor_italic') }}"><i>I</i></button>
                <button type="button" class="editor-button" data-editor-command="underline" title="{{ __('ui.jobs.editor_underline') }}"><u>U</u></button>
                <button type="button" class="editor-button" data-editor-command="insertUnorderedList" title="{{ __('ui.jobs.editor_bullet_list') }}">•</button>
                <button type="button" class="editor-button" data-editor-command="insertOrderedList" title="{{ __('ui.jobs.editor_numbered_list') }}">1.</button>
                <button type="button" class="editor-button" data-editor-command="format:blockquote" title="{{ __('ui.jobs.editor_quote') }}">❝</button>
                <button type="button" class="editor-button" data-editor-command="createLink" data-editor-link-prompt="{{ __('ui.jobs.editor_link_prompt') }}" title="{{ __('ui.jobs.editor_link') }}">{{ __('ui.jobs.editor_link') }}</button>
            </div>
            <div data-editor-body contenteditable="true" class="editor-body field" style="min-height:24rem;line-height:1.8"></div>
        </div>
        <textarea id="body" name="body" class="field" rows="18" data-editor-textarea>{{ old('body', $post->body) }}</textarea>
    </div>
    <div class="flex gap-2">
        <button type="submit" class="btn-primary">{{ __('ui.common.save') }}</button>
        <a href="{{ route('admin.blog.index') }}" class="btn-outline">{{ __('ui.admin.back') }}</a>
    </div>
</form>
@endsection
