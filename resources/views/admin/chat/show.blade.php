{{--
    Admin chat thread for one madrasah. The admin's own replies sit
    on an emerald tint, the reps' messages on white; every message
    body is escaped output ({{ }}).
--}}
@extends('layouts.admin')

@section('title', __('ui.admin.chat_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.chat_title'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ $madrasah->displayName() }}</h1>
<p class="mt-1 text-sm text-stone-500">
    {{ $reps->isNotEmpty() ? $reps->implode(', ') : __('ui.admin.chat_no_reps') }}
    · <a href="{{ route('admin.chat.index') }}" class="font-semibold text-emerald-800 hover:underline">{{ __('ui.admin.chat_title') }}</a>
</p>

@if($messages->isEmpty())
    <p class="card mt-6 p-4 text-sm text-stone-500">{{ __('ui.admin.chat_empty') }}</p>
@else
    <ul class="mt-6 space-y-3" aria-label="{{ __('ui.admin.chat_title') }}">
        @foreach($messages as $message)
            @php($mine = $message->sender_id === auth()->id())
            <li class="{{ $mine ? 'ml-auto bg-emerald-50 ring-emerald-100' : 'bg-white ring-line' }} max-w-2xl rounded-2xl px-4 py-3 ring-1">
                <p class="text-xs font-semibold {{ $mine ? 'text-emerald-900' : 'text-stone-600' }}">
                    {{ $mine ? __('ui.admin.chat_you') : ($message->sender?->name ?? '—') }}
                    <span class="font-normal text-stone-500">· {{ $message->created_at->format('d/m/Y H:i') }}</span>
                </p>
                <p class="mt-1 whitespace-pre-line text-[15px] text-emerald-950">{{ $message->body }}</p>
            </li>
        @endforeach
    </ul>
@endif

<form action="{{ route('admin.chat.store', $madrasah) }}" method="POST" class="card mt-6 p-4">
    @csrf
    <label for="f-chat-body" class="text-sm font-semibold text-emerald-950">{{ __('ui.admin.chat_message_label') }}</label>
    <textarea id="f-chat-body" name="body" rows="3" maxlength="2000" required class="field mt-1" placeholder="{{ __('ui.admin.chat_placeholder') }}">{{ old('body') }}</textarea>
    @error('body')<p class="field-error">{{ $message }}</p>@enderror
    <div class="mt-3">
        <button type="submit" class="btn-primary">{{ __('ui.admin.chat_send') }}</button>
    </div>
</form>
@endsection
