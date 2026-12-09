@extends('emails.layout')

@section('content')
    @if($premiumRequest->status === 'approved')
        <p>{{ __('notifications.mail.premium_decided_line_approved', [
            'name' => $premiumRequest->madrasah?->displayName() ?? '—',
            'plan' => $premiumRequest->plan?->name ?? '—',
            'price' => number_format($premiumRequest->price_bdt ?? 0),
            'expires' => $premiumRequest->expires_at?->format('d/m/Y') ?? '—',
        ]) }}</p>
    @else
        <p>{{ __('notifications.mail.premium_decided_line_rejected', [
            'name' => $premiumRequest->madrasah?->displayName() ?? '—',
            'plan' => $premiumRequest->plan?->name ?? '—',
        ]) }}</p>
        @if($premiumRequest->admin_notes)
            <p style="background: #f5f5f4; border-radius: 8px; padding: 12px;">{{ $premiumRequest->admin_notes }}</p>
        @endif
    @endif
@endsection
