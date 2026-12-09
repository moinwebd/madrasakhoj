@extends('layouts.app')

@section('title', __('ui.admin.links_title') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.links_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.links_intro') }}</p>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.links_cli') }} <code class="rounded bg-stone-100 px-1">php artisan madrasakhoj:check-links</code></p>
<p class="mt-1 text-sm text-stone-500">
    {{ __('ui.admin.links_ok') }}: {{ \App\Support\Numbers::count($okCount) }}
    @if($lastChecked) · {{ __('ui.admin.links_last_checked') }}: {{ \Carbon\Carbon::parse($lastChecked)->format('d/m/Y H:i') }} @endif
</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

<section class="mt-8">
    @if($broken->isEmpty())
        <p class="text-sm text-stone-500">{{ __('ui.admin.no_broken_links') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($broken as $check)
                <li class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-red-100">
                    <p>
                        <a href="{{ route('admin.madrasahs.show', $check->madrasah) }}" class="font-semibold text-emerald-900 underline">{{ $check->madrasah->displayName() }}</a>
                        <span class="ml-2 rounded bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800">{{ $check->statusLabel() }}</span>
                    </p>
                    <p class="mt-1 text-sm text-stone-600">{{ $check->url }}</p>
                    <p class="mt-1 text-xs text-stone-400">
                        @if($check->http_status) HTTP {{ $check->http_status }} · @endif
                        {{ $check->error ?? '' }} · {{ __('ui.admin.checked_at') }}: {{ $check->checked_at?->format('d/m/Y H:i') ?? '—' }}
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
