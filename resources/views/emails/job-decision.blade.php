@extends('emails.layout')

@section('content')
    @if($job->status === 'approved')
        <p>{{ __('notifications.mail.job_decided_line_approved', [
            'title' => $job->title,
            'madrasah' => $job->madrasah?->displayName() ?? '—',
        ]) }}</p>
    @else
        <p>{{ __('notifications.mail.job_decided_line_rejected', [
            'title' => $job->title,
            'madrasah' => $job->madrasah?->displayName() ?? '—',
        ]) }}</p>
        @if($job->admin_notes)
            <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $job->admin_notes }}</p>
        @endif
    @endif
@endsection
