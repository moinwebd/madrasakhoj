@extends('layouts.app')

@section('title', 'প্রতিনিধি ড্যাশবোর্ড — মাদ্রাসাখোঁজ')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">প্রতিনিধি ড্যাশবোর্ড</h1>
<p class="mt-1 text-sm text-stone-500">আপনার মাদ্রাসার তথ্য দেখুন আর হালনাগাদের অনুরোধ পাঠান। কোনো পরিবর্তন সরাসরি প্রকাশ হয় না — অ্যাডমিন যাচাই করে অনুমোদন করলে তবেই দেখাবে।</p>

@if($madrasahs->count() > 1)
    <div class="mt-4 flex flex-wrap gap-2">
        @foreach($madrasahs as $m)
            <a href="{{ route('rep.dashboard', ['madrasah' => $m->id]) }}" class="rounded-lg px-3 py-1 text-sm font-bold ring-1 {{ $madrasah && $m->id === $madrasah->id ? 'bg-emerald-700 text-white ring-emerald-700' : 'bg-white text-stone-700 ring-stone-200' }}">{{ $m->name_bn ?? $m->name }}</a>
        @endforeach
    </div>
@endif

@if(! $madrasah)
    <p class="mt-6 rounded-xl bg-white p-4 text-sm text-stone-500 shadow-sm ring-1 ring-stone-100">আপনার সাথে এখনো কোনো মাদ্রাসা যুক্ত করা হয়নি। অ্যাডমিন যুক্ত করলে এখানে দেখাবে।</p>
@else
    <section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
        <h2 class="text-lg font-bold text-emerald-950">{{ $madrasah->name_bn ?? $madrasah->name }}</h2>
        <p class="mt-1 text-sm text-stone-500">
            {{ $madrasah->typeLabel() }}
            @if($madrasah->district) · {{ $madrasah->district->name_bn }} @endif
            · {{ $madrasah->verified ? 'যাচাই করা হয়েছে' : 'যাচাই হয়নি' }}
            · <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="font-semibold text-emerald-800 underline">পাবলিক প্রোফাইল দেখুন</a>
        </p>

        {{-- Profile completion --}}
        <div class="mt-4">
            <p class="text-sm font-bold">প্রোফাইল সম্পূর্ণ: {{ $completion['percent'] }}%</p>
            <div class="mt-1 h-3 w-full overflow-hidden rounded-full bg-stone-100">
                <div class="h-3 rounded-full bg-emerald-700" style="width: {{ $completion['percent'] }}%"></div>
            </div>
            @if($completion['missing'])
                <p class="mt-2 text-sm text-stone-600">যা বাকি আছে: {{ implode(', ', $completion['missing']) }}</p>
            @else
                <p class="mt-2 text-sm font-semibold text-emerald-800">প্রোফাইল সম্পূর্ণ হয়েছে।</p>
            @endif
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('rep.update-requests.create', $madrasah) }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">তথ্য হালনাগাদের অনুরোধ পাঠান</a>
            <a href="{{ route('rep.notices.create', $madrasah) }}" class="rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-800 ring-1 ring-emerald-300">নতুন নোটিশ লিখুন</a>
            @if(! $madrasah->verified && ! $pendingVerification)
                <form action="{{ route('rep.verification-requests.store', $madrasah) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-800 ring-1 ring-emerald-300">যাচাইয়ের অনুরোধ পাঠান</button>
                </form>
            @endif
        </div>
        @if($pendingVerification)
            <p class="mt-2 text-sm text-amber-800">যাচাইয়ের অনুরোধ জমা আছে ({{ $pendingVerification->created_at->format('d/m/Y') }}) — অ্যাডমিনের সিদ্ধান্তের অপেক্ষায় আছে।</p>
        @endif
    </section>

    {{-- Analytics --}}
    <section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
        <h2 class="text-lg font-bold text-emerald-950">পরিসংখ্যান</h2>
        <dl class="mt-2 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            <div class="rounded-lg bg-stone-50 p-3 ring-1 ring-stone-100"><dt class="font-bold text-stone-500">প্রোফাইল দেখা</dt><dd class="mt-1 text-xl font-bold">{{ $madrasah->views_count }}</dd></div>
            <div class="rounded-lg bg-stone-50 p-3 ring-1 ring-stone-100"><dt class="font-bold text-stone-500">ফোনে ক্লিক</dt><dd class="mt-1 text-xl font-bold">{{ $clicks['phone'] }}</dd></div>
            <div class="rounded-lg bg-stone-50 p-3 ring-1 ring-stone-100"><dt class="font-bold text-stone-500">ইমেইলে ক্লিক</dt><dd class="mt-1 text-xl font-bold">{{ $clicks['email'] }}</dd></div>
            <div class="rounded-lg bg-stone-50 p-3 ring-1 ring-stone-100"><dt class="font-bold text-stone-500">ওয়েবসাইটে ক্লিক</dt><dd class="mt-1 text-xl font-bold">{{ $clicks['website'] }}</dd></div>
        </dl>
        <p class="mt-2 text-xs text-stone-500">প্রোফাইল দেখা আর ক্লিক গোনা হয় এক সেশনে একবার করে; পরিচিত বট গোনা হয় না।</p>
    </section>

    {{-- Cover image request --}}
    <section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
        <h2 class="text-lg font-bold text-emerald-950">কভার ছবি</h2>
        @if($madrasah->coverImageUrl())
            <img src="{{ $madrasah->coverImageUrl() }}" alt="কভার ছবি" width="{{ $madrasah->cover_image_width ?? 1200 }}" height="{{ $madrasah->cover_image_height ?? 800 }}" class="mt-3 max-h-48 rounded-lg object-cover" decoding="async">
        @else
            <p class="mt-2 text-sm text-stone-500">এখনো কোনো কভার ছবি নেই।</p>
        @endif
        @if($pendingCoverRequests->isNotEmpty())
            <p class="mt-2 text-sm text-amber-800">একটি কভার ছবির অনুরোধ অপেক্ষমাণ আছে ({{ $pendingCoverRequests->first()->created_at->format('d/m/Y') }})।</p>
            <form action="{{ route('rep.cover-requests.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">অনুরোধ বাতিল করুন</button>
            </form>
        @endif
        <form action="{{ route('rep.cover-requests.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" required class="text-sm">
            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">নতুন কভার ছবির অনুরোধ পাঠান</button>
        </form>
        <p class="mt-1 text-xs text-stone-500">সর্বোচ্চ ২ MB; ছবি নিজে থেকেই ছোট হয়ে ২০০ KB-র মধ্যে আসবে। অ্যাডমিন অনুমোদন করলে তবেই বদলাবে।</p>
        @error('cover')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </section>

    {{-- Pending update requests --}}
    <section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
        <h2 class="text-lg font-bold text-emerald-950">অপেক্ষমাণ হালনাগাদের অনুরোধ ({{ $pendingUpdateRequests->count() }}টি)</h2>
        @if($pendingUpdateRequests->isEmpty())
            <p class="mt-2 text-sm text-stone-500">কোনো অপেক্ষমাণ অনুরোধ নেই।</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach($pendingUpdateRequests as $r)
                    <li class="rounded-lg bg-stone-50 px-4 py-2 text-sm ring-1 ring-stone-100">
                        {{ $r->user?->name ?? '' }} · {{ $r->created_at->format('d/m/Y H:i') }} —
                        {{ collect(array_keys($r->changes ?? []))->map(fn ($f) => \App\Support\UpdateRequestFields::LABELS[$f] ?? $f)->implode(', ') }}
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Recent notices --}}
    <section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
        <h2 class="text-lg font-bold text-emerald-950">সাম্প্রতিক নোটিশ</h2>
        @if($notices->isEmpty())
            <p class="mt-2 text-sm text-stone-500">এখনো কোনো নোটিশ নেই।</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach($notices as $notice)
                    <li class="rounded-lg bg-stone-50 px-4 py-2 text-sm ring-1 ring-stone-100">
                        <span class="font-semibold">{{ $notice->title }}</span>
                        <span class="text-stone-500">— {{ $notice->status === 'published' ? 'প্রকাশিত' : ($notice->status === 'rejected' ? 'বাতিল' : 'খসড়া') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
@endsection
