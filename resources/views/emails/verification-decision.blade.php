@extends('emails.layout')

@section('content')
    @if($verificationRequest->status === 'approved')
        <p>{{ __('notifications.mail.verification_decided_line_approved', [
            'name' => $verificationRequest->madrasah?->displayName() ?? '—',
        ]) }}</p>
    @else
        <p>{{ __('notifications.mail.verification_decided_line_rejected', [
            'name' => $verificationRequest->madrasah?->displayName() ?? '—',
        ]) }}</p>
        @if($verificationRequest->notes)
            <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $verificationRequest->notes }}</p>
        @endif
    @endif
@endsection
