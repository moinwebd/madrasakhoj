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

{{-- Cover image: ONE compressed photo per madrasah (not a gallery).
     Admin-only. Only the madrasah's own verified photo — never a
     stock photo or another madrasah's photo. Uploaded files are
     converted to WebP (max 1200px, ~200 KB) before storing. --}}
<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="text-lg font-bold text-emerald-950">কভার ছবি</h2>
    <p class="mt-1 text-sm text-stone-500">মাদ্রাসার নিজের একটি যাচাই করা ছবি — সর্বোচ্চ ২ MB, JPEG/PNG/WebP। ছবি নিজে থেকেই ছোট হয়ে ২০০ KB-র মধ্যে আসবে (WebP, সর্বোচ্চ ১২০০ পিক্সেল)। ছবি না থাকলে প্রোফাইলে কিছু দেখাবে না।</p>
    @if($madrasah->coverImageUrl())
        <img src="{{ $madrasah->coverImageUrl() }}" alt="{{ ($madrasah->name_bn ?? $madrasah->name) . ' এর ছবি' }}" width="{{ $madrasah->cover_image_width ?? 1200 }}" height="{{ $madrasah->cover_image_height ?? 800 }}" class="mt-3 max-h-64 rounded-lg object-cover" decoding="async">
        <p class="mt-2 text-xs text-stone-500">{{ $madrasah->cover_image_width }}×{{ $madrasah->cover_image_height }} পিক্সেল · {{ $madrasah->cover_image_path }}</p>
        <form action="{{ route('admin.madrasahs.cover.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">কভার ছবি সরান</button>
        </form>
    @else
        <p class="mt-2 text-sm text-stone-500">এখনো কোনো কভার ছবি নেই।</p>
    @endif
    <form action="{{ route('admin.madrasahs.cover.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
        @csrf
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" required class="text-sm">
        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">কভার ছবি আপলোড করুন</button>
    </form>
    @error('cover')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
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
