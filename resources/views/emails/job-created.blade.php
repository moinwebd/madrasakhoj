@extends('emails.layout')

@section('content')
    <p>{{ __('notifications.mail.job_created_line', [
        'title' => $job->title,
        'madrasah' => $job->madrasah?->displayName() ?? '—',
    ]) }}</p>
@endsection
