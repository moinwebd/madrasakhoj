@extends('emails.layout')

@section('content')
    <p>{{ __('notifications.mail.submission_line', ['name' => $submission->name_bn ?? $submission->name]) }}</p>
    <ul>
        @if($submission->district)
            <li>{{ $submission->district->name_bn }}</li>
        @endif
        @if($submission->phone)
            <li>{{ $submission->phone }}</li>
        @endif
    </ul>
@endsection
