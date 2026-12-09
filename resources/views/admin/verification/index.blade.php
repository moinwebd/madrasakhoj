@extends('layouts.app')

@section('title', 'যাচাই কেন্দ্র — অ্যাডমিন')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">যাচাই কেন্দ্র</h1>
<p class="mt-1 text-sm text-stone-500">যাচাই হয়নি এমন মাদ্রাসা আর সম্প্রতি যাচাই করা মাদ্রাসা — এক জায়গায়। যাচাই করলে ইতিহাসে লেখা থাকে।</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">← ড্যাশবোর্ডে ফিরুন</a></p>

{{-- Phase 2: verification requests from representatives. Approving a
     request happens by verifying the madrasah below; declining uses
     the button here. --}}
<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">প্রতিনিধিদের যাচাইয়ের অনুরোধ ({{ $pendingVerificationRequests->count() }}টি)</h2>
    @if($pendingVerificationRequests->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো অপেক্ষমাণ যাচাইয়ের অনুরোধ নেই।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($pendingVerificationRequests as $vr)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <a href="{{ route('admin.madrasahs.show', $vr->madrasah) }}" class="font-semibold text-emerald-900 underline">{{ $vr->madrasah->name_bn ?? $vr->madrasah->name }}</a>
                        <span class="text-sm text-stone-500">— {{ $vr->user?->name ?? '' }} · {{ $vr->created_at->format('d/m/Y') }}</span>
                        @if($vr->notes)<span class="block text-sm text-stone-600">{{ $vr->notes }}</span>@endif
                    </span>
                    <span class="flex gap-2">
                        <form action="{{ route('admin.madrasahs.verify', $vr->madrasah) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">যাচাই করুন</button>
                        </form>
                        <form action="{{ route('admin.verification-requests.reject', $vr) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">বাতিল করুন</button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">যাচাই হয়নি ({{ $unverified->count() }}টি)</h2>
    @if($unverified->isEmpty())
        <p class="mt-2 text-sm text-stone-500">সব মাদ্রাসাই যাচাই করা হয়েছে।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($unverified as $m)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <a href="{{ route('admin.madrasahs.show', $m) }}" class="font-semibold text-emerald-900 underline">{{ $m->name_bn ?? $m->name }}</a>
                        <span class="text-sm text-stone-500">— {{ $m->typeLabel() }} · {{ $m->district->name_bn ?? '' }} · উৎস: {{ $m->source ?? '—' }}</span>
                    </span>
                    <span class="flex gap-2">
                        <form action="{{ route('admin.madrasahs.verify', $m) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">যাচাই করুন</button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">সম্প্রতি যাচাই করা হয়েছে ({{ $recentlyVerified->count() }}টি)</h2>
    @if($recentlyVerified->isEmpty())
        <p class="mt-2 text-sm text-stone-500">এখনো কোনো মাদ্রাসা যাচাই করা হয়নি।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($recentlyVerified as $m)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <a href="{{ route('admin.madrasahs.show', $m) }}" class="font-semibold text-emerald-900 underline">{{ $m->name_bn ?? $m->name }}</a>
                        <span class="text-sm text-stone-500">— {{ $m->typeLabel() }} · {{ $m->district->name_bn ?? '' }}</span>
                    </span>
                    <span class="text-sm text-stone-500">শেষ যাচাই: {{ $m->last_verified_at?->format('d/m/Y') ?? '—' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
