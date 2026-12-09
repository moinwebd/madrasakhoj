@extends('layouts.app')

@section('title', 'কার্যকলাপের লগ — অ্যাডমিন')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">অ্যাডমিন কার্যকলাপের লগ</h1>
<p class="mt-1 text-sm text-stone-500">কে কখন কী করলেন — অনুমোদন, বাতিল, যাচাই, আমদানি, রপ্তানি, ব্যাকআপ সব এখানে লেখা থাকে।</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">← ড্যাশবোর্ডে ফিরুন</a></p>

<section class="mt-8">
    @if($logs->isEmpty())
        <p class="text-sm text-stone-500">এখনো কোনো কার্যকলাপ লেখা হয়নি।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($logs as $log)
                <li class="rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold text-emerald-900">{{ $log->action }}</p>
                    @if($log->description)<p class="text-sm text-stone-600">{{ $log->description }}</p>@endif
                    <p class="mt-1 text-xs text-stone-400">{{ $log->user?->name ?? 'সিস্টেম' }} · {{ $log->created_at->format('d/m/Y H:i') }}{{ $log->ip ? ' · '.$log->ip : '' }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
</section>
@endsection
