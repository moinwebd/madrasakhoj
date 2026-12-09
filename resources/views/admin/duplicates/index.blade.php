@extends('layouts.app')

@section('title', 'ডুপ্লিকেট রিপোর্ট — অ্যাডমিন')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">সম্ভাব্য ডুপ্লিকেট</h1>
<p class="mt-1 text-sm text-stone-500">একই নাম + একই জেলা, অথবা একই ফোন নম্বর — এমন জোড়াগুলো এখানে দেখায়। কিছুই নিজে থেকে এক করা হয় না; প্রতিটি জোড়া দেখে আপনাকেই সিদ্ধান্ত নিতে হবে।</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">← ড্যাশবোর্ডে ফিরুন</a></p>

<section class="mt-8">
    @if(empty($pairs))
        <p class="text-sm text-stone-500">কোনো সম্ভাব্য ডুপ্লিকেট পাওয়া যায়নি।</p>
    @else
        <p class="text-sm text-stone-600">{{ count($pairs) }}টি জোড়া পাওয়া গেছে।</p>
        <ul class="mt-2 space-y-3">
            @foreach($pairs as $pair)
                <li class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-amber-100">
                    <p class="text-sm font-bold text-amber-900">
                        কারণ: {{ in_array('name', $pair['reasons']) ? 'একই নাম + একই জেলা' : '' }}{{ in_array('name', $pair['reasons']) && in_array('phone', $pair['reasons']) ? ' ও ' : '' }}{{ in_array('phone', $pair['reasons']) ? 'একই ফোন নম্বর' : '' }}
                    </p>
                    <p class="mt-1">
                        <a href="{{ route('admin.madrasahs.show', $pair['a']) }}" class="font-semibold text-emerald-900 underline">{{ $pair['a']->name_bn ?? $pair['a']->name }}</a>
                        <span class="text-sm text-stone-500">({{ $pair['a']->district->name_bn ?? '' }}{{ $pair['a']->phone ? ' · '.$pair['a']->phone : '' }})</span>
                    </p>
                    <p class="mt-1">
                        <a href="{{ route('admin.madrasahs.show', $pair['b']) }}" class="font-semibold text-emerald-900 underline">{{ $pair['b']->name_bn ?? $pair['b']->name }}</a>
                        <span class="text-sm text-stone-500">({{ $pair['b']->district->name_bn ?? '' }}{{ $pair['b']->phone ? ' · '.$pair['b']->phone : '' }})</span>
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
