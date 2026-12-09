@extends('layouts.app')

@section('title', __('ui.admin.cover_requests_title') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.cover_requests_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.cover_requests_intro') }}</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.pending_heading') }} ({{ \App\Support\Numbers::count($pending->count()) }})</h2>
    @if($pending->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_pending') }}</p>
    @else
        <ul class="mt-2 space-y-4">
            @foreach($pending as $r)
                <li class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
                    <p class="font-bold text-emerald-950">{{ $r->madrasah->displayName() }}</p>
                    <p class="text-sm text-stone-500">{{ $r->user?->name ?? '' }} · {{ $r->created_at->format('d/m/Y H:i') }}</p>
                    @if($r->previewUrl())
                        <img src="{{ $r->previewUrl() }}" alt="{{ __('ui.admin.proposed_cover') }}" width="{{ $r->width ?? 1200 }}" height="{{ $r->height ?? 800 }}" class="mt-3 max-h-64 rounded-lg object-cover" decoding="async">
                        <p class="mt-1 text-xs text-stone-500">{{ $r->width }}×{{ $r->height }} {{ __('ui.admin.pixels') }}</p>
                    @else
                        <p class="mt-2 text-sm text-red-600">{{ __('ui.admin.cover_file_missing') }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form action="{{ route('admin.cover-requests.approve', $r) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.approve') }}</button>
                        </form>
                        <form action="{{ route('admin.cover-requests.reject', $r) }}" method="POST" class="inline">
                            @csrf
                            <input type="text" name="admin_notes" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="rounded-lg border border-stone-300 px-3 py-1 text-sm">
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reject') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.recent_decisions') }}</h2>
    @if($decided->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_decisions') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($decided as $r)
                <li class="rounded-lg bg-white px-4 py-2 text-sm shadow-sm ring-1 ring-stone-100">
                    <span class="font-semibold">{{ $r->madrasah->displayName() }}</span>
                    — {{ $r->statusLabel() }} · {{ $r->reviewedBy?->name ?? '' }} · {{ $r->reviewed_at?->format('d/m/Y H:i') ?? '' }}
                    @if($r->admin_notes)<p class="mt-1 text-stone-600">{{ $r->admin_notes }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
