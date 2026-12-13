@extends('layouts.admin')

@section('title', __('ui.admin.blog_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.blog_title'))
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.blog_title') }} ({{ \App\Support\Numbers::format($posts->total()) }})</h1>
        <p class="page-sub">{{ __('ui.admin.blog_intro') }}</p>
    </div>
    <a href="{{ route('admin.blog.create') }}" class="btn-primary btn-sm">{{ __('ui.admin.new_post') }}</a>
</div>

@if(session('success'))
    <p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900 ring-1 ring-emerald-800/20">{{ session('success') }}</p>
@endif

@if($posts->isEmpty())
    <div class="mt-6">@include('admin.partials.empty-state', ['text' => __('ui.admin.no_posts')])</div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead><tr>
                <th scope="col">{{ __('ui.admin.post_title') }}</th>
                <th scope="col">{{ __('ui.admin.filter_status') }}</th>
                <th scope="col">{{ __('ui.admin.published_at') }}</th>
                <th scope="col"></th>
            </tr></thead>
            <tbody>
            @foreach($posts as $post)
                <tr>
                    <td><a href="{{ route('admin.blog.edit', $post) }}" class="font-semibold text-emerald-900 underline">{{ $post->title }}</a>
                        <div class="text-xs text-stone-500">/blog/{{ $post->slug }}</div></td>
                    <td>{{ $post->status === 'published' ? __('ui.common.published') : __('ui.common.draft') }}</td>
                    <td>{{ $post->published_at?->translatedFormat('j F Y') ?? '—' }}</td>
                    <td class="text-right">
                        <form action="{{ route('admin.blog.destroy', $post) }}" method="POST" onsubmit="return confirm('{{ __('ui.admin.confirm_delete') }}')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-outline btn-sm">{{ __('ui.common.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $posts->links() }}</div>
@endif
@endsection
