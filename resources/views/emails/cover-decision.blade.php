@extends('emails.layout')

@section('content')
    <p>{{ __($lineKey, [
        'name' => $coverRequest->madrasah?->displayName() ?? '—',
    ]) }}</p>
    @if($coverRequest->status === 'rejected' && $coverRequest->admin_notes)
        <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $coverRequest->admin_notes }}</p>
    @endif
@endsection
