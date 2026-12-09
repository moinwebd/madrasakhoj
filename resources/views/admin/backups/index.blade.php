@extends('layouts.app')

@section('title', 'ব্যাকআপ — অ্যাডমিন')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">ডাটাবেস ব্যাকআপ</h1>
<p class="mt-1 text-sm text-stone-500">ব্যাকআপ ফাইলগুলো সার্ভারের private ফোল্ডারে থাকে — পাবলিক থেকে কেউ খুলতে পারবে না। রিস্টোর করলে বর্তমান ডাটাবেস পুরো মুছে যাবে, তাই রিস্টোরের আগে আরেকটা ব্যাকআপ নিয়ে নিন।</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">← ড্যাশবোর্ডে ফিরুন</a></p>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="font-bold text-emerald-950">এখনই ব্যাকআপ নিন</h2>
    <form action="{{ route('admin.backups.create') }}" method="POST" class="mt-2">
        @csrf
        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">ব্যাকআপ তৈরি করুন</button>
    </form>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">ব্যাকআপের তালিকা ({{ count($backups) }}টি)</h2>
    @if(empty($backups))
        <p class="mt-2 text-sm text-stone-500">এখনো কোনো ব্যাকআপ নেই।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($backups as $b)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span class="font-semibold">{{ $b['name'] }}</span>
                    <span class="text-sm text-stone-500">{{ number_format($b['size']) }} বাইট · {{ date('d/m/Y H:i', $b['modified_at']) }}</span>
                    <a href="{{ route('admin.backups.download', $b['name']) }}" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">ডাউনলোড</a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8 rounded-xl bg-red-50 p-4 ring-1 ring-red-100">
    <h2 class="font-bold text-red-900">ব্যাকআপ থেকে রিস্টোর করুন</h2>
    <p class="mt-1 text-sm text-red-800">সতর্কতা: রিস্টোর করলে বর্তমান সব তথ্য মুছে যাবে এবং ব্যাকআপের তথ্য বসবে। শুধু .sql ফাইল চলবে, সর্বোচ্চ ১০ MB।</p>
    <form action="{{ route('admin.backups.restore') }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-3">
        @csrf
        <div>
            <label for="backup" class="block text-sm font-bold text-stone-700">ব্যাকআপ ফাইল (.sql)</label>
            <input type="file" id="backup" name="backup" accept=".sql" required class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2">
            @error('backup')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-start gap-2 text-sm font-semibold text-red-900">
            <input type="checkbox" name="confirm" value="1" required class="mt-1">
            <span>আমি বুঝেছি — বর্তমান ডাটাবেস মুছে যাবে।</span>
        </label>
        @error('confirm')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 font-bold text-white">রিস্টোর করুন</button>
    </form>
    <p class="mt-3 text-xs text-stone-500">সার্ভার থেকে রিস্টোর করতে চাইলে: <code class="rounded bg-stone-100 px-1">php artisan madrasakhoj:restore &lt;ফাইলের নাম&gt;</code></p>
</section>
@endsection
