@extends('layouts.app')

@section('title', 'আমার পছন্দের মাদ্রাসা — মাদ্রাসাখোঁজ')
@section('meta_description', 'আপনার পছন্দ করা মাদ্রাসার তালিকা — এই তালিকা শুধু আপনার ব্রাউজারে থাকে, কোনো অ্যাকাউন্ট বা ব্যক্তিগত তথ্য লাগে না।')
@section('canonical', url('/pochondo'))
@section('og_url', url('/pochondo'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">আমার পছন্দের মাদ্রাসা</h1>
<p class="mt-1 text-sm text-stone-500">এই তালিকা শুধু এই ব্রাউজারে থাকে — কোনো অ্যাকাউন্ট খুলতে হয় না, কোনো ব্যক্তিগত তথ্য জমা হয় না।</p>

@if($madrasahs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">এখনো কোনো মাদ্রাসা পছন্দ করা হয়নি</p>
        <p class="mt-1 text-sm text-stone-500">তালিকা থেকে “☆ পছন্দ করুন” চাপলে সেটি এখানে দেখা যাবে।</p>
        <p class="mt-4"><a href="{{ route('madrasahs.index') }}" class="rounded-lg bg-emerald-800 px-5 py-2 font-bold text-white">মাদ্রাসা খুঁজুন</a></p>
    </div>
@else
    <p class="mt-4 text-sm text-stone-500">{{ $madrasahs->count() }}টি মাদ্রাসা পছন্দ করা হয়েছে</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($madrasahs as $madrasah)
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                <div class="mt-0">
                    <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $madrasah->typeLabel() }}</span>
                    @if($madrasah->levelLabel())
                        <span class="ml-1 inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">{{ $madrasah->levelLabel() }}</span>
                    @endif
                </div>
                <h2 class="mt-3 text-lg font-bold leading-snug text-emerald-950">
                    <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="hover:underline">{{ $madrasah->name_bn ?? $madrasah->name }}</a>
                </h2>
                <p class="text-sm text-stone-500">{{ $madrasah->name }}</p>
                <p class="mt-2 text-sm text-stone-600">{{ $madrasah->district?->name_bn }}{{ $madrasah->division ? ', '.$madrasah->division->name_bn.' বিভাগ' : '' }}</p>
                @if($madrasah->admission_open)
                    <p class="mt-2 text-sm font-semibold text-emerald-700">ভর্তি খোলা আছে</p>
                @endif
                <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST" class="mt-4">
                    @csrf
                    <button type="submit" class="text-sm font-bold text-amber-600 hover:underline">★ পছন্দ থেকে সরান</button>
                </form>
            </div>
        @endforeach
    </div>
@endif
@endsection
