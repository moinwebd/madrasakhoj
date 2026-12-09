@extends('layouts.app')

@section('title', __('ui.admin.verification_title') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.verification_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.verification_intro') }}</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

{{-- Phase 2: verification requests from representatives. Approving a
     request happens by verifying the madrasah below; declining uses
     the button here. --}}
<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.verification_requests') }} ({{ \App\Support\Numbers::count($pendingVerificationRequests->count()) }})</h2>
    @if($pendingVerificationRequests->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_verification_requests') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($pendingVerificationRequests as $vr)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <a href="{{ route('admin.madrasahs.show', $vr->madrasah) }}" class="font-semibold text-emerald-900 underline">{{ $vr->madrasah->displayName() }}</a>
                        <span class="text-sm text-stone-500">— {{ $vr->user?->name ?? '' }} · {{ $vr->created_at->format('d/m/Y') }}</span>
                        @if($vr->notes)<span class="block text-sm text-stone-600">{{ $vr->notes }}</span>@endif
                    </span>
                    <span class="flex gap-2">
                        <form action="{{ route('admin.madrasahs.verify', $vr->madrasah) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.verify') }}</button>
                        </form>
                        <form action="{{ route('admin.verification-requests.reject', $vr) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reject') }}</button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.unverified_heading') }} ({{ \App\Support\Numbers::count($unverified->count()) }})</h2>
    @if($unverified->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.all_verified') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($unverified as $m)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <a href="{{ route('admin.madrasahs.show', $m) }}" class="font-semibold text-emerald-900 underline">{{ $m->displayName() }}</a>
                        <span class="text-sm text-stone-500">— {{ $m->typeLabel() }} · {{ $m->district?->displayName() ?? '' }} · {{ __('ui.admin.source_label') }}: {{ $m->source ?? '—' }}</span>
                    </span>
                    <span class="flex gap-2">
                        <form action="{{ route('admin.madrasahs.verify', $m) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.verify') }}</button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.recently_verified') }} ({{ \App\Support\Numbers::count($recentlyVerified->count()) }})</h2>
    @if($recentlyVerified->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_recently_verified') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($recentlyVerified as $m)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <a href="{{ route('admin.madrasahs.show', $m) }}" class="font-semibold text-emerald-900 underline">{{ $m->displayName() }}</a>
                        <span class="text-sm text-stone-500">— {{ $m->typeLabel() }} · {{ $m->district?->displayName() ?? '' }}</span>
                    </span>
                    <span class="text-sm text-stone-500">{{ __('ui.admin.last_verified') }}: {{ $m->last_verified_at?->format('d/m/Y') ?? '—' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
