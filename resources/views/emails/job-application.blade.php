@extends('emails.layout')

@section('content')
    <p>{{ __('notifications.mail.job_application_line', [
        'applicant' => $application->name,
        'title' => $application->job?->title ?? '—',
        'madrasah' => $application->job?->madrasah?->displayName() ?? '—',
        'phone' => $application->phone,
    ]) }}</p>
    @if($application->message)
        <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $application->message }}</p>
    @endif
@endsection
