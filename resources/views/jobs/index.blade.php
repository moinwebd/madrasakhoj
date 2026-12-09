@extends('layouts.app')

@section('title', 'মাদ্রাসার চাকরি | MadrasaKhoj')
@section('meta_description', 'বাংলাদেশের মাদ্রাসার শিক্ষক ও কর্মী নিয়োগের যাচাই করা বিজ্ঞপ্তি — পদ, বেতন ও আবেদনের শেষ তারিখসহ।')
@section('canonical', url('/chakri'))
@section('og_url', url('/chakri'))
@push('head')
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
    ['name' => 'মাদ্রাসার চাকরি', 'url' => url('/chakri')],
]])
@endpush
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">মাদ্রাসার চাকরি</h1>
<p class="mt-1 text-sm text-stone-500">শুধু অ্যাডমিন-যাচাই করা বিজ্ঞপ্তিই এখানে প্রকাশিত হয়।</p>

@if($jobs->isEmpty())
    <div class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-100">
        <p class="text-lg font-semibold">এখনো কোনো চাকরির বিজ্ঞপ্তি নেই</p>
        <p class="mt-1 text-sm text-stone-500">কোনো মাদ্রাসা শিক্ষক বা কর্মী নিয়োগের বিজ্ঞপ্তি দিলে, যাচাইয়ের পর এখানে দেখা যাবে।</p>
    </div>
@else
    <div class="mt-6 grid gap-4">
        @foreach($jobs as $job)
            <a href="{{ route('jobs.show', $job->id) }}" class="block rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100 hover:ring-emerald-400">
                <h2 class="text-lg font-bold text-emerald-950">{{ $job->title }}</h2>
                <p class="mt-1 text-sm text-stone-600">{{ $job->madrasah->name_bn ?? $job->madrasah->name }} · {{ $job->district?->name_bn }}</p>
                <p class="mt-1 text-sm text-stone-500">
                    @if($job->deadline) আবেদনের শেষ তারিখ: {{ $job->deadline->format('d/m/Y') }} @endif
                </p>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $jobs->links() }}</div>
@endif
@endsection
