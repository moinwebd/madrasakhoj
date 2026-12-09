@extends('layouts.app')

@section('title', 'CSV আমদানি — অ্যাডমিন')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">CSV আমদানি</h1>
<p class="mt-1 text-sm text-stone-500">একসাথে অনেক মাদ্রাসা যোগ করতে CSV ফাইল আপলোড করুন। প্রথমে প্রতিটি সারি যাচাই করে দেখানো হবে — ভুল সারি আর সম্ভাব্য ডুপ্লিকেট কখনো নিজে থেকে ঢুকবে না। আমদানি করা মাদ্রাসা সবসময় যাচাই ছাড়াই (verified=false) তৈরি হয়।</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">← ড্যাশবোর্ডে ফিরুন</a></p>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="font-bold text-emerald-950">CSV-এর কলাম</h2>
    <p class="mt-1 text-sm text-stone-600">আবশ্যক: <strong>name</strong> (বা বাংলা নাম), <strong>type</strong> (alia / qawmi / nurani / hifz / kindergarten / ebtedayee), <strong>district</strong> (জেলার slug বা বাংলা নাম)।</p>
    <p class="mt-1 text-sm text-stone-600">ঐচ্ছিক: name_bn, upazila, address, phone, email, website, founded_year, muhtamim, teachers_count, students_count, gender, level, residential, admission_open, eiin, description, departments, facilities, boards।</p>
    <p class="mt-1 text-sm text-stone-600">সর্বোচ্চ ৫০০ সারি, ফাইল সর্বোচ্চ ২ MB। বাংলা হেডারও চলবে (যেমন: নাম, ধরন, জেলা)।</p>

    <form action="{{ route('admin.import.preview') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3">
        @csrf
        <div>
            <label for="csv" class="block text-sm font-bold text-stone-700">CSV ফাইল</label>
            <input type="file" id="csv" name="csv" accept=".csv,text/csv" required class="mt-1 block w-full rounded-lg border border-stone-300 px-3 py-2">
            @error('csv')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">যাচাই করে দেখুন</button>
    </form>
</section>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="font-bold text-emerald-950">রপ্তানি</h2>
    <p class="mt-1 text-sm text-stone-600">সব মাদ্রাসা CSV হিসেবে ডাউনলোড করুন।</p>
    <p class="mt-2"><a href="{{ route('admin.export') }}" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">CSV ডাউনলোড করুন</a></p>
</section>
@endsection
