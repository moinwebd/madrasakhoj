@extends('layouts.app')

@section('title', 'নতুন নোটিশ — প্রতিনিধি')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">নতুন নোটিশ</h1>
<p class="mt-1 text-sm text-stone-500">{{ $madrasah->name_bn ?? $madrasah->name }} — নোটিশটি খসড়া হিসেবে জমা হবে; অ্যাডমিন প্রকাশ করলে তবেই নোটিশ বোর্ডে দেখাবে।</p>
<p class="mt-2"><a href="{{ route('rep.dashboard', ['madrasah' => $madrasah->id]) }}" class="font-semibold text-emerald-800 underline">← ড্যাশবোর্ডে ফিরুন</a></p>

<form action="{{ route('rep.notices.store', $madrasah) }}" method="POST" class="mt-6 space-y-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    @csrf
    <div>
        <label for="n-title" class="text-sm font-bold">শিরোনাম *</label>
        <input id="n-title" type="text" name="title" value="{{ old('title') }}" required maxlength="255" class="mt-1 w-full rounded-lg border px-3 py-2">
        @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="n-body" class="text-sm font-bold">বিস্তারিত *</label>
        <textarea id="n-body" name="body" rows="5" required maxlength="5000" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('body') }}</textarea>
        @error('body')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="n-date" class="text-sm font-bold">প্রকাশের তারিখ (ঐচ্ছিক)</label>
        <input id="n-date" type="date" name="publish_date" value="{{ old('publish_date') }}" class="mt-1 w-full rounded-lg border px-3 py-2">
        @error('publish_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 font-bold text-white">খসড়া হিসেবে জমা দিন</button>
</form>
@endsection
