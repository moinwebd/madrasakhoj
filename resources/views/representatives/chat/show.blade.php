{{--
    Representative ↔ admin chat thread (one thread per madrasah).
    The rep's own messages sit on an emerald tint, the admin's on
    white; every message body is escaped output ({{ }}).
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.chat_title') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.chat_title'))
@section('rep_subtitle', __('ui.rep.chat_intro', ['name' => $madrasah->displayName()]))

@section('rep_content')
@if($messages->isEmpty())
    <p class="card p-4 text-sm text-stone-500">{{ __('ui.rep.chat_empty') }}</p>
@else
    <ul class="space-y-3" aria-label="{{ __('ui.rep.chat_title') }}">
        @foreach($messages as $message)
            @php($mine = $message->sender_id === auth()->id())
            <li class="{{ $mine ? 'ml-auto bg-emerald-50 ring-emerald-100' : 'bg-white ring-line' }} max-w-2xl rounded-2xl px-4 py-3 ring-1">
                <p class="text-xs font-semibold {{ $mine ? 'text-emerald-900' : 'text-stone-600' }}">
                    {{ $mine ? __('ui.rep.chat_you') : __('ui.rep.chat_admin') }}
                    <span class="font-normal text-stone-500">· {{ $message->created_at->format('d/m/Y H:i') }}</span>
                </p>
                <p class="mt-1 whitespace-pre-line text-[15px] text-emerald-950">{{ $message->body }}</p>
            </li>
        @endforeach
    </ul>
@endif

<form action="{{ route('rep.chat.store', $madrasah) }}" method="POST" class="card mt-6 p-4">
    @csrf
    <label for="f-chat-body" class="text-sm font-semibold text-emerald-950">{{ __('ui.rep.chat_message_label') }}</label>
    <textarea id="f-chat-body" name="body" rows="3" maxlength="2000" required class="field mt-1" placeholder="{{ __('ui.rep.chat_placeholder') }}">{{ old('body') }}</textarea>
    @error('body')<p class="field-error">{{ $message }}</p>@enderror
    <div class="mt-3">
        <button type="submit" class="btn-primary">{{ __('ui.rep.chat_send') }}</button>
    </div>
</form>
@endsection
