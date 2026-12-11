@extends('emails.layout')

@section('content')
    <p>{{ __('notifications.mail.chat_message_line', [
        'sender' => $chatMessage->sender?->name ?? '—',
        'name' => $chatMessage->madrasah?->displayName() ?? '—',
    ]) }}</p>
    <blockquote style="border-left: 3px solid #065f46; margin: 12px 0; padding: 8px 12px; background: #f5f5f4;">{{ $chatMessage->body }}</blockquote>
@endsection
