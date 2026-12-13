@extends('emails.layout')

@section('content')
    <p>{{ __($lineKey, ['name' => $name]) }}</p>
    @if($submission->status === 'rejected' && $submission->admin_notes)
        <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $submission->admin_notes }}</p>
    @endif
@endsection
