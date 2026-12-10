@extends('layouts.admin')

@section('title', __('ui.admin.cover_requests_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.cover_requests_title'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.cover_requests_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.cover_requests_intro') }}</p>

<section class="mt-8">
    <h2 class="section-title">{{ __('ui.admin.pending_heading') }} ({{ \App\Support\Numbers::count($pending->count()) }})</h2>
    @if($pending->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_pending')])
    @else
        <ul class="mt-2 space-y-4">
            @foreach($pending as $r)
                <li class="card p-4">
                    <p class="font-semibold text-emerald-950">{{ $r->madrasah->displayName() }} <span class="badge-soft ml-1">{{ $r->kindLabel() }}</span></p>
                    <p class="text-sm text-stone-500">{{ $r->user?->name ?? '' }} · {{ $r->created_at->format('d/m/Y H:i') }}</p>
                    @if($r->previewUrl())
                        @if($r->kind === 'logo')
                            <div class="mt-3 flex h-28 w-28 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 ring-1 ring-line">
                                <img src="{{ $r->previewUrl() }}" alt="{{ __('ui.admin.proposed_logo') }}" width="{{ $r->width ?? 512 }}" height="{{ $r->height ?? 512 }}" class="h-full w-full object-contain" decoding="async">
                            </div>
                        @else
                            <img src="{{ $r->previewUrl() }}" alt="{{ __('ui.admin.proposed_cover') }}" width="{{ $r->width ?? 1200 }}" height="{{ $r->height ?? 800 }}" class="mt-3 max-h-64 rounded-lg object-cover" decoding="async">
                        @endif
                        <p class="field-hint">{{ $r->width }}×{{ $r->height }} {{ __('ui.admin.pixels') }}</p>
                    @else
                        <p class="mt-2 text-sm text-red-600">{{ __('ui.admin.cover_file_missing') }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form action="{{ route('admin.cover-requests.approve', $r) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.approve') }}</button>
                        </form>
                        <form action="{{ route('admin.cover-requests.reject', $r) }}" method="POST" class="inline">
                            @csrf
                            <input type="text" name="admin_notes" aria-label="{{ __('ui.admin.reject_reason_ph') }}" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="field py-1.5 text-sm">
                            <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.reject') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="section-title">{{ __('ui.admin.recent_decisions') }}</h2>
    @if($decided->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_decisions')])
    @else
        <ul class="mt-2 space-y-2">
            @foreach($decided as $r)
                <li class="card px-4 py-2 text-sm">
                    <span class="font-semibold">{{ $r->madrasah->displayName() }}</span>
                    <span class="badge-soft ml-1">{{ $r->kindLabel() }}</span>
                    — {{ $r->statusLabel() }} · {{ $r->reviewedBy?->name ?? '' }} · {{ $r->reviewed_at?->format('d/m/Y H:i') ?? '' }}
                    @if($r->admin_notes)<p class="mt-1 text-stone-600">{{ $r->admin_notes }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
