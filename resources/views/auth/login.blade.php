@extends('layouts.app')

@section('title', 'অ্যাডমিন লগইন — মাদ্রাসাখোঁজ')
@section('meta_description', 'মাদ্রাসাখোঁজ অ্যাডমিন লগইন। এই পাতাটি শুধু অ্যাডমিনের জন্য।')

@section('content')
<section class="mx-auto max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-100">
    <h1 class="text-2xl font-bold text-emerald-950">অ্যাডমিন লগইন</h1>
    <p class="mt-1 text-sm text-stone-500">শুধু অ্যাডমিন লগইন করতে পারেন। নতুন অ্যাকাউন্ট খোলার ব্যবস্থা নেই।</p>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-900">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-bold text-stone-700">ইমেইল</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" autocomplete="email">
        </div>
        <div>
            <label for="password" class="block text-sm font-bold text-stone-700">পাসওয়ার্ড</label>
            <input id="password" type="password" name="password" required
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" autocomplete="current-password">
        </div>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="remember"> আমাকে মনে রাখুন
        </label>
        <button type="submit" class="w-full rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">লগইন করুন</button>
    </form>
</section>
@endsection
