@extends('layouts.app')

@section('title', 'কভার ছবির অনুরোধ — অ্যাডমিন')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">কভার ছবির অনুরোধ</h1>
<p class="mt-1 text-sm text-stone-500">প্রতিনিধিদের পাঠানো কভার ছবি। অনুমোদন করলে নতুন ছবিটি প্রোফাইলের কভার হবে (আগের ছবি মুছে যাবে); বাতিল করলে অপেক্ষমাণ ছবিটি মুছে যাবে। শুধু মাদ্রাসার নিজের যাচাই করা ছবিই অনুমোদন করুন — স্টক ছবি বা অন্য মাদ্রাসার ছবি নয়।</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">← ড্যাশবোর্ডে ফিরুন</a></p>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">অপেক্ষমাণ ({{ $pending->count() }}টি)</h2>
    @if($pending->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো অপেক্ষমাণ অনুরোধ নেই।</p>
    @else
        <ul class="mt-2 space-y-4">
            @foreach($pending as $r)
                <li class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
                    <p class="font-bold text-emerald-950">{{ $r->madrasah->name_bn ?? $r->madrasah->name }}</p>
                    <p class="text-sm text-stone-500">{{ $r->user?->name ?? '' }} · {{ $r->created_at->format('d/m/Y H:i') }}</p>
                    @if($r->previewUrl())
                        <img src="{{ $r->previewUrl() }}" alt="প্রস্তাবিত কভার ছবি" width="{{ $r->width ?? 1200 }}" height="{{ $r->height ?? 800 }}" class="mt-3 max-h-64 rounded-lg object-cover" decoding="async">
                        <p class="mt-1 text-xs text-stone-500">{{ $r->width }}×{{ $r->height }} পিক্সেল</p>
                    @else
                        <p class="mt-2 text-sm text-red-600">ছবির ফাইলটি পাওয়া যায়নি।</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form action="{{ route('admin.cover-requests.approve', $r) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">অনুমোদন করুন</button>
                        </form>
                        <form action="{{ route('admin.cover-requests.reject', $r) }}" method="POST" class="inline">
                            @csrf
                            <input type="text" name="admin_notes" placeholder="বাতিলের কারণ (ঐচ্ছিক)" class="rounded-lg border border-stone-300 px-3 py-1 text-sm">
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">বাতিল করুন</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">সাম্প্রতিক সিদ্ধান্ত</h2>
    @if($decided->isEmpty())
        <p class="mt-2 text-sm text-stone-500">এখনো কোনো সিদ্ধান্ত নেওয়া হয়নি।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($decided as $r)
                <li class="rounded-lg bg-white px-4 py-2 text-sm shadow-sm ring-1 ring-stone-100">
                    <span class="font-semibold">{{ $r->madrasah->name_bn ?? $r->madrasah->name }}</span>
                    — {{ $r->statusLabel() }} · {{ $r->reviewedBy?->name ?? '' }} · {{ $r->reviewed_at?->format('d/m/Y H:i') ?? '' }}
                    @if($r->admin_notes)<p class="mt-1 text-stone-600">{{ $r->admin_notes }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
