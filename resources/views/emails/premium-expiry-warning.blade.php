@extends('emails.layout')

@section('content')
    <p>{{ __('notifications.mail.premium_expiry_line', [
        'name' => $premiumRequest->madrasah?->displayName() ?? '—',
        'plan' => $premiumRequest->plan?->name ?? '—',
        'expires' => $premiumRequest->expires_at?->format('d/m/Y') ?? '—',
        'days' => $premiumRequest->expires_at ? max(0, (int) now()->diffInDays($premiumRequest->expires_at, false)) : 0,
    ]) }}</p>
@endsection
