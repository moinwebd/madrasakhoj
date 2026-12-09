@extends('layouts.app')

@section('title', 'অ্যাডমিন — মাদ্রাসাখোঁজ')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">অ্যাডমিন ড্যাশবোর্ড</h1>
<p class="mt-1 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">সতর্কতা: এই পাতায় এখনো লগইন নেই — লাইভে তোলার আগে অবশ্যই অথেনটিকেশন (লগইন) যোগ করতে হবে।</p>

<div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $totalMadrasahs }}</p><p class="text-sm text-stone-500">মোট মাদ্রাসা</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $verifiedMadrasahs }}</p><p class="text-sm text-stone-500">যাচাই করা</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $pendingJobs->count() }}</p><p class="text-sm text-stone-500">অপেক্ষমাণ চাকরি</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $approvedJobs }}</p><p class="text-sm text-stone-500">প্রকাশিত চাকরি</p></div>
</div>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">যাচাই হয়নি এমন মাদ্রাসা ({{ $unverifiedMadrasahs->count() }}টি)</h2>
    @if($unverifiedMadrasahs->isEmpty())
        <p class="mt-2 text-sm text-stone-500">সব মাদ্রাসাই যাচাই করা হয়েছে।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($unverifiedMadrasahs as $m)
                <li class="rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">{{ $m->name_bn ?? $m->name }} — {{ $m->typeLabel() }}</li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">অপেক্ষমাণ চাকরির বিজ্ঞপ্তি</h2>
    @if($pendingJobs->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো অপেক্ষমাণ বিজ্ঞপ্তি নেই।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($pendingJobs as $job)
                <li class="rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">{{ $job->title }} — {{ $job->madrasah->name_bn ?? $job->madrasah->name }}</li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">তথ্যে অমিল / যাচাই বাকি আছে ({{ $flaggedMadrasahs->count() }}টি)</h2>
    @if($flaggedMadrasahs->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো ফ্ল্যাগ নেই।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($flaggedMadrasahs as $m)
                <li class="rounded-lg bg-amber-50 px-4 py-3 ring-1 ring-amber-100">
                    <a href="{{ route('madrasahs.show', $m->slug) }}" class="font-semibold text-emerald-900 underline">{{ $m->name_bn ?? $m->name }}</a>
                    <p class="mt-1 text-sm text-amber-900">{{ $m->data_notes }}</p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
