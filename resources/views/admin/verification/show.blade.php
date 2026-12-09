@extends('layouts.app')

@section('title', 'মাদ্রাসার বিবরণ — অ্যাডমিন')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ $madrasah->name_bn ?? $madrasah->name }}</h1>
<p class="mt-1 text-sm text-stone-500">
    {{ $madrasah->typeLabel() }}
    @if($madrasah->district) · {{ $madrasah->district->name_bn }} @endif
    @if($madrasah->upazila) · {{ $madrasah->upazila->name_bn }} @endif
    · {{ $madrasah->verified ? 'যাচাই করা হয়েছে' : 'যাচাই হয়নি' }}
</p>
<p class="mt-2">
    <a href="{{ route('admin.verification.index') }}" class="font-semibold text-emerald-800 underline">← যাচাই কেন্দ্রে ফিরুন</a>
    @if($madrasah->verified)
        · <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="font-semibold text-emerald-800 underline">পাবলিক প্রোফাইল দেখুন</a>
    @endif
</p>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="text-lg font-bold text-emerald-950">তথ্যের উৎস ও যাচাই</h2>
    <dl class="mt-2 space-y-1 text-sm text-stone-700">
        <p><span class="font-bold">উৎস:</span> {{ $madrasah->source ?? '—' }}</p>
        <p><span class="font-bold">শেষ যাচাই:</span> {{ $madrasah->last_verified_at?->format('d/m/Y') ?? '—' }}</p>
        <p><span class="font-bold">শেষ আপডেট:</span> {{ $madrasah->updated_at->format('d/m/Y H:i') }}</p>
        @if($madrasah->data_notes)<p><span class="font-bold">নোট:</span> {{ $madrasah->data_notes }}</p>@endif
        @if($madrasah->website)
            <p><span class="font-bold">ওয়েবসাইট:</span> <a href="{{ $madrasah->website }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $madrasah->website }}</a>
            @if($madrasah->linkCheck)
                — লিংক চেক: {{ $madrasah->linkCheck->statusLabel() }} ({{ $madrasah->linkCheck->checked_at?->format('d/m/Y H:i') ?? '—' }})
            @endif
            </p>
        @endif
    </dl>
    <div class="mt-3 flex gap-2">
        @if($madrasah->verified)
            <form action="{{ route('admin.madrasahs.unverify', $madrasah) }}" method="POST" class="inline">
                @csrf
                <input type="text" name="notes" placeholder="বাতিলের কারণ (ঐচ্ছিক)" class="rounded-lg border border-stone-300 px-3 py-1 text-sm">
                <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">যাচাই বাতিল করুন</button>
            </form>
        @else
            <form action="{{ route('admin.madrasahs.verify', $madrasah) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">যাচাই করুন</button>
            </form>
        @endif
    </div>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">যাচাইয়ের ইতিহাস ({{ $madrasah->verificationHistories->count() }}টি)</h2>
    @if($madrasah->verificationHistories->isEmpty())
        <p class="mt-2 text-sm text-stone-500">এখনো কোনো ইতিহাস নেই।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($madrasah->verificationHistories as $h)
                <li class="rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold">{{ $h->actionLabel() }}</p>
                    <p class="text-sm text-stone-600">{{ $h->user?->name ?? 'সিস্টেম' }} · {{ $h->created_at->format('d/m/Y H:i') }}</p>
                    @if($h->notes)<p class="mt-1 text-sm text-stone-600">{{ $h->notes }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
