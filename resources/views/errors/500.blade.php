@extends('layouts.app')

@section('title', 'সাময়িক সমস্যা — মাদ্রাসাখোঁজ')
@section('robots', 'noindex')

@section('content')
<section class="mx-auto max-w-xl rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
    <p class="text-5xl font-bold text-emerald-900">৫০০</p>
    <h1 class="mt-3 text-2xl font-bold text-emerald-950">দুঃখিত, সাময়িক সমস্যা হয়েছে</h1>
    <p class="mt-2 text-stone-600">কিছুক্ষণ পর আবার চেষ্টা করুন। সমস্যাটি চলতে থাকলে অ্যাডমিনকে জানান।</p>
    <a href="{{ route('home') }}" class="mt-6 inline-block rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">হোমপেজে ফিরুন</a>
</section>
@endsection
