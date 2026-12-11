@extends('emails.layout')

@section('content')
    @if($notice->status === 'published')
        <p>{{ __('notifications.mail.notice_decided_line_approved', [
            'title' => $notice->title,
            'madrasah' => $notice->madrasah?->displayName() ?? '—',
        ]) }}</p>
    @else
        <p>{{ __('notifications.mail.notice_decided_line_rejected', [
            'title' => $notice->title,
            'madrasah' => $notice->madrasah?->displayName() ?? '—',
        ]) }}</p>
        @if($notice->admin_notes)
            <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $notice->admin_notes }}</p>
        @endif
    @endif
@endsection
