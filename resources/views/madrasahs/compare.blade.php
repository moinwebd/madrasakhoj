@extends('layouts.app')

{{-- Comparison (Phase 3): side-by-side table for 2-3 verified madrasahs.
     A missing value is shown as "—" (তথ্য নেই) — never invented. --}}
@php
    // Boolean casts turn null into false, so read the raw value to tell
    // "unknown" apart from "no".
    $boolLabel = function ($madrasah, $field) {
        $raw = $madrasah->getAttributes()[$field] ?? null;
        if ($raw === null) {
            return '—';
        }
        return (bool) $raw ? 'হ্যাঁ' : 'না';
    };
    $rows = [
        'ধরন' => fn ($m) => $m->typeLabel(),
        'জেলা' => fn ($m) => $m->district?->name_bn ?? '—',
        'বিভাগ' => fn ($m) => $m->division ? $m->division->name_bn . ' বিভাগ' : '—',
        'উপজেলা' => fn ($m) => $m->upazila?->name_bn ?? '—',
        'প্রতিষ্ঠার সাল' => fn ($m) => $m->founded_year ? \App\Support\Bengali::digits($m->founded_year) : '—',
        'ছাত্র সংখ্যা' => fn ($m) => $m->students_count ? \App\Support\Bengali::digits($m->students_count) : '—',
        'শিক্ষক সংখ্যা' => fn ($m) => $m->teachers_count ? \App\Support\Bengali::digits($m->teachers_count) : '—',
        'লিঙ্গ' => fn ($m) => $m->genderLabel() ?? '—',
        'স্তর' => fn ($m) => $m->levelLabel() ?? '—',
        'আবাসিক' => fn ($m) => $boolLabel($m, 'residential'),
        'ভর্তি খোলা আছে' => fn ($m) => $boolLabel($m, 'admission_open'),
        'গড় রেটিং' => fn ($m) => ($avg = $m->averageRating()) !== null
            ? \App\Support\Bengali::digits(number_format($avg, 1)) . ' (' . \App\Support\Bengali::digits($m->approvedReviewsCount()) . 'টি রিভিউ)'
            : '—',
        'ফোন' => fn ($m) => $m->phone ?? '—',
        'ওয়েবসাইট' => fn ($m) => $m->website ?? '—',
    ];
@endphp
@section('title', 'মাদ্রাসা তুলনা | MadrasaKhoj')
@section('meta_description', 'বাংলাদেশের মাদ্রাসা পাশাপাশি তুলনা করুন — ধরন, জেলা, প্রতিষ্ঠার সাল, ছাত্র-শিক্ষক সংখ্যা ও ভর্তির তথ্য।')
@section('content')
<a href="{{ route('madrasahs.index') }}" class="text-sm text-emerald-800 underline">← সব মাদ্রাসা</a>

<h1 class="mt-3 text-2xl font-bold text-emerald-950">মাদ্রাসা তুলনা</h1>
<p class="mt-1 text-sm text-stone-500">“—” মানে তথ্যটি যাচাই করা হয়নি — বানানো হয়নি।</p>

<div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-100">
    <table class="w-full min-w-[520px] text-left text-sm">
        <thead>
            <tr class="border-b border-stone-100">
                <th class="px-4 py-3 font-bold text-stone-500"></th>
                @foreach($madrasahs as $madrasah)
                    <th class="px-4 py-3">
                        <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="font-bold text-emerald-800 underline">{{ $madrasah->name_bn ?? $madrasah->name }}</a>
                        <span class="block text-xs font-normal text-stone-500">{{ $madrasah->name }}</span>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $label => $value)
                <tr class="border-b border-stone-50 last:border-0">
                    <th class="px-4 py-3 font-bold text-stone-500">{{ $label }}</th>
                    @foreach($madrasahs as $madrasah)
                        <td class="px-4 py-3">
                            @if($label === 'ওয়েবসাইট' && $madrasah->website)
                                <a href="{{ $madrasah->website }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $madrasah->website }}</a>
                            @else
                                {{ $value($madrasah) }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<p class="mt-4 text-sm text-stone-500">আরও মাদ্রাসা তুলনা করতে <a href="{{ route('madrasahs.index') }}" class="text-emerald-800 underline">তালিকা থেকে বেছে নিন</a>।</p>
@endsection
