{{--
    Admin chat inbox: one row per madrasah that has messages, newest
    conversation first. Each row shows the reps, the last message
    and an unread count (reps' messages not opened yet).
--}}
@extends('layouts.admin')

@section('title', __('ui.admin.chat_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.chat_title'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.chat_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.chat_intro') }}</p>

@if($conversations->isEmpty())
    <p class="card mt-6 p-4 text-sm text-stone-500">{{ __('ui.admin.chat_empty') }}</p>
@else
    <ul class="mt-6 space-y-2">
        @foreach($conversations as $c)
            <li class="card px-4 py-3">
                <a href="{{ route('admin.chat.show', $c['madrasah']) }}" class="block">
                    <span class="flex items-center gap-2">
                        <span class="font-semibold text-emerald-950 hover:underline">{{ $c['madrasah']->displayName() }}</span>
                        @if($c['unread'] > 0)
                            <span class="admin-link-count">{{ \App\Support\Numbers::format($c['unread']) }}</span>
                        @endif
                    </span>
                    <span class="mt-0.5 block text-sm text-stone-500">
                        {{ $c['reps']->isNotEmpty() ? $c['reps']->implode(', ') : __('ui.admin.chat_no_reps') }}
                    </span>
                    @if($c['last'])
                        <span class="mt-1 block truncate text-sm text-emerald-950">{{ $c['last']->body }}</span>
                        <span class="mt-0.5 block text-xs text-stone-500">{{ $c['last']->sender?->name ?? '—' }} · {{ $c['last']->created_at->format('d/m/Y H:i') }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
@endsection
