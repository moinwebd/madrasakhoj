@extends('emails.layout')

@section('content')
    <p>{{ __('notifications.mail.premium_request_line', [
        'name' => $premiumRequest->madrasah?->displayName() ?? '—',
        'plan' => $premiumRequest->plan?->name ?? '—',
        'method' => $premiumRequest->payment_method ? (\App\Models\PremiumRequest::PAYMENT_METHODS[$premiumRequest->payment_method] ?? $premiumRequest->payment_method) : '—',
        'trx' => $premiumRequest->trx_id ?? '—',
    ]) }}</p>
@endsection
