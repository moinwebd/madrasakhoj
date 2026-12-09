@extends('layouts.app')

@section('title', 'পাতাটি পাওয়া যায়নি — মাদ্রাসাখোঁজ')
@section('robots', 'noindex')

@section('content')
<section class="mx-auto max-w-xl rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
    <p class="text-5xl font-bold text-emerald-900">৪০৪</p>
    <h1 class="mt-3 text-2xl font-bold text-emerald-950">এই পাতাটি পাওয়া যায়নি</h1>
    <p class="mt-2 text-stone-600">লিংকটি ভুল হতে পারে, অথবা পাতাটি সরিয়ে নেওয়া হয়েছে।</p>
    <a href="{{ route('home') }}" class="mt-6 inline-block rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">হোমপেজে ফিরুন</a>
</section>
@endsection
