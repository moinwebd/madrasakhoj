@extends('emails.layout')

@section('content')
    @if($updateRequest->status === 'approved')
        <p>{{ __('notifications.mail.update_request_decided_line_approved', ['name' => $updateRequest->madrasah?->displayName() ?? '—']) }}</p>
    @else
        <p>{{ __('notifications.mail.update_request_decided_line_rejected', ['name' => $updateRequest->madrasah?->displayName() ?? '—']) }}</p>
        @if($updateRequest->admin_notes)
            <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $updateRequest->admin_notes }}</p>
        @endif
    @endif
@endsection
