@extends('layouts.app')

@section('title', 'অ্যাডমিন — মাদ্রাসাখোঁজ')
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">অ্যাডমিন ড্যাশবোর্ড</h1>
<p class="mt-1 text-sm text-stone-500">লগইন করেছেন: {{ auth()->user()->name }} ({{ auth()->user()->email }})</p>

<div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-5">
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $totalMadrasahs }}</p><p class="text-sm text-stone-500">মোট মাদ্রাসা</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $verifiedMadrasahs }}</p><p class="text-sm text-stone-500">যাচাই করা</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $pendingSubmissions->count() }}</p><p class="text-sm text-stone-500">অপেক্ষমাণ জমা/দাবি</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $pendingApplications->count() }}</p><p class="text-sm text-stone-500">অপেক্ষমাণ আবেদন</p></div>
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100"><p class="text-2xl font-bold">{{ $pendingReviews->count() }}</p><p class="text-sm text-stone-500">অপেক্ষমাণ রিভিউ</p></div>
</div>

<nav class="mt-6 flex flex-wrap gap-2 text-sm font-semibold">
    <a href="{{ route('admin.verification.index') }}" class="rounded-lg bg-emerald-700 px-3 py-1 text-white">যাচাই কেন্দ্র</a>
    <a href="{{ route('admin.duplicates.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">ডুপ্লিকেট</a>
    <a href="{{ route('admin.import.create') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">CSV আমদানি / রপ্তানি</a>
    <a href="{{ route('admin.activity.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">কার্যকলাপের লগ</a>
    <a href="{{ route('admin.links.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">ভাঙা লিংক @if($brokenLinksCount > 0) ({{ $brokenLinksCount }}) @endif</a>
    <a href="{{ route('admin.backups.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">ব্যাকআপ</a>
    <a href="{{ route('admin.update-requests.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">হালনাগাদের অনুরোধ @if($pendingUpdateRequestsCount > 0) ({{ $pendingUpdateRequestsCount }}) @endif</a>
    <a href="{{ route('admin.cover-requests.index') }}" class="rounded-lg bg-white px-3 py-1 text-emerald-900 ring-1 ring-stone-200">কভার ছবির অনুরোধ @if($pendingCoverRequestsCount > 0) ({{ $pendingCoverRequestsCount }}) @endif</a>
</nav>

{{-- Phase 2 portal: pending representative work at a glance. --}}
<p class="mt-4 text-sm text-stone-600">প্রতিনিধি পোর্টাল: অপেক্ষমাণ হালনাগাদের অনুরোধ {{ $pendingUpdateRequestsCount }}টি · কভার ছবির অনুরোধ {{ $pendingCoverRequestsCount }}টি · যাচাইয়ের অনুরোধ {{ $pendingVerificationRequestsCount }}টি · খসড়া নোটিশ {{ $draftNoticesCount }}টি।</p>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">পরিসংখ্যান</h2>
    <div class="mt-2 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
            <h3 class="font-bold text-emerald-950">ধরন অনুযায়ী মাদ্রাসা</h3>
            <ul class="mt-2 space-y-1 text-sm text-stone-700">
                @foreach($byType as $type => $count)
                    <li class="flex justify-between"><span>{{ \App\Models\Madrasah::TYPES[$type] ?? $type }}</span><span class="font-bold">{{ $count }}টি</span></li>
                @endforeach
            </ul>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
            <h3 class="font-bold text-emerald-950">বিভাগ অনুযায়ী মাদ্রাসা</h3>
            <ul class="mt-2 space-y-1 text-sm text-stone-700">
                @foreach($byDivision as $division)
                    <li class="flex justify-between"><span>{{ $division->name_bn }}</span><span class="font-bold">{{ $division->madrasahs_count }}টি</span></li>
                @endforeach
            </ul>
        </div>
    </div>
    <p class="mt-2 text-sm text-stone-600">অপেক্ষমাণ: নতুন জমা {{ $pendingNewCount }}টি · দাবি {{ $pendingClaimsCount }}টি · চাকরির বিজ্ঞপ্তি {{ $pendingJobsCount }}টি · ভাঙা/খোলা-যায়-না লিংক {{ $brokenLinksCount }}টি।</p>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">সাম্প্রতিক কার্যকলাপ</h2>
    @if($recentActivity->isEmpty())
        <p class="mt-2 text-sm text-stone-500">এখনো কোনো কার্যকলাপ লেখা হয়নি।</p>
    @else
        <ul class="mt-2 space-y-1 text-sm text-stone-600">
            @foreach($recentActivity as $log)
                <li class="rounded-lg bg-white px-3 py-2 ring-1 ring-stone-100">{{ $log->description ?? $log->action }} — <span class="text-xs text-stone-400">{{ $log->user?->name ?? 'সিস্টেম' }} · {{ $log->created_at->format('d/m/Y H:i') }}</span></li>
            @endforeach
        </ul>
        <p class="mt-2"><a href="{{ route('admin.activity.index') }}" class="text-sm font-semibold text-emerald-800 underline">সব লগ দেখুন →</a></p>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">অপেক্ষমাণ জমা ও দাবি ({{ $pendingSubmissions->count() }}টি)</h2>
    @if($pendingSubmissions->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো অপেক্ষমাণ জমা নেই।</p>
    @else
        <ul class="mt-2 space-y-3">
            @foreach($pendingSubmissions as $s)
                <li class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold text-emerald-900">{{ $s->kindLabel() }} — {{ $s->name_bn ?? $s->name ?? ($s->madrasah->name_bn ?? $s->madrasah->name ?? '') }}</p>
                    <p class="mt-1 text-sm text-stone-600">
                        @if($s->kind === 'claim')
                            দাবিদার: {{ $s->claimant_name }} ({{ $s->relation }}) · {{ $s->claimant_phone ?? $s->claimant_email }} · {{ $s->message }}
                        @else
                            {{ $s->type ? \App\Models\Madrasah::TYPES[$s->type] : '' }}
                            @if($s->district) · {{ $s->district->name_bn }} @endif
                            @if($s->phone) · ফোন: {{ $s->phone }} @endif
                            @if($s->description) · {{ $s->description }} @endif
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-stone-400">{{ $s->created_at->format('d/m/Y H:i') }}</p>
                    <div class="mt-2 flex gap-2">
                        <form action="{{ route('admin.submissions.approve', $s) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">অনুমোদন করুন</button>
                        </form>
                        <form action="{{ route('admin.submissions.reject', $s) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">বাতিল করুন</button>
                        </form>
                    </div>
                    <p class="mt-1 text-xs text-amber-800">অনুমোদন করলে নতুন মাদ্রাসা যাচাই ছাড়াই (verified=false) তৈরি হবে; দাবির ক্ষেত্রে প্রোফাইলে কোনো পরিবর্তন হবে না।</p>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">অপেক্ষমাণ রিভিউ ({{ $pendingReviews->count() }}টি)</h2>
    <p class="mt-1 text-sm text-stone-500">অনুমোদন করলেই রিভিউ প্রোফাইলে দেখা যাবে; বাতিল করলে আর কখনো দেখা যাবে না।</p>
    @if($pendingReviews->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো অপেক্ষমাণ রিভিউ নেই।</p>
    @else
        <ul class="mt-2 space-y-3">
            @foreach($pendingReviews as $review)
                <li class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold text-emerald-900">{{ $review->name }} — {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                    <p class="mt-1 text-sm text-stone-600">{{ $review->comment }}</p>
                    <p class="mt-1 text-xs text-stone-400">{{ $review->madrasah->name_bn ?? $review->madrasah->name }} · {{ $review->created_at->format('d/m/Y H:i') }}</p>
                    <div class="mt-2 flex gap-2">
                        <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">প্রকাশ করুন</button>
                        </form>
                        <form action="{{ route('admin.reviews.reject', $review) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">বাতিল করুন</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">যাচাই হয়নি এমন মাদ্রাসা ({{ $unverifiedMadrasahs->count() }}টি)</h2>
    @if($unverifiedMadrasahs->isEmpty())
        <p class="mt-2 text-sm text-stone-500">সব মাদ্রাসাই যাচাই করা হয়েছে।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($unverifiedMadrasahs as $m)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>{{ $m->name_bn ?? $m->name }} — {{ $m->typeLabel() }}</span>
                    <form action="{{ route('admin.madrasahs.verify', $m) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">যাচাই করুন</button>
                    </form>
                </li>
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
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>{{ $job->title }} — {{ $job->madrasah->name_bn ?? $job->madrasah->name }}</span>
                    <span class="flex gap-2">
                        <form action="{{ route('admin.jobs.approve', $job) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">প্রকাশ করুন</button>
                        </form>
                        <form action="{{ route('admin.jobs.reject', $job) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">বাতিল করুন</button>
                        </form>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">চাকরির আবেদন (অপেক্ষমাণ)</h2>
    @if($pendingApplications->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো অপেক্ষমাণ আবেদন নেই।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($pendingApplications as $app)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>{{ $app->name }} ({{ $app->phone }}) — {{ $app->job->title }} · {{ $app->job->madrasah->name_bn ?? $app->job->madrasah->name }}@if($app->message) — “{{ $app->message }}”@endif</span>
                    <form action="{{ route('admin.applications.reviewed', $app) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">পর্যালোচিত</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">নোটিশ বোর্ড</h2>
    <p class="mt-2"><a href="{{ route('admin.notices.create') }}" class="font-semibold text-emerald-800 underline">+ নতুন নোটিশ লিখুন</a></p>
    @if($notices->isEmpty())
        <p class="mt-2 text-sm text-stone-500">কোনো নোটিশ নেই।</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($notices as $notice)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span>
                        <span class="font-semibold">{{ $notice->title }}</span>
                        <span class="text-sm text-stone-500">— {{ $notice->status === 'published' ? 'প্রকাশিত' : ($notice->status === 'rejected' ? 'বাতিল' : 'খসড়া') }}{{ $notice->madrasah ? ' · ' . ($notice->madrasah->name_bn ?? $notice->madrasah->name) : '' }}</span>
                    </span>
                    @if($notice->status !== 'published')
                        <span class="flex gap-2">
                            <form action="{{ route('admin.notices.publish', $notice) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">প্রকাশ করুন</button>
                            </form>
                            @if($notice->status === 'draft')
                                <form action="{{ route('admin.notices.reject', $notice) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">বাতিল করুন</button>
                                </form>
                            @endif
                        </span>
                    @endif
                </li>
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
