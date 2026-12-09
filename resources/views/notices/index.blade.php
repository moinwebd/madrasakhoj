@extends('layouts.app')

@section('title', 'ভর্তি বিজ্ঞপ্তি — মাদ্রাসাখোঁজ')
@section('meta_description', 'বাংলাদেশের মাদ্রাসার ভর্তি বিজ্ঞপ্তি ও নোটিশ — মাদ্রাসাখোঁজ।')
@section('canonical', url('/notices'))
@section('og_url', url('/notices'))
@push('head')
@include('partials.breadcrumb-jsonld', ['items' => [
    ['name' => 'মাদ্রাসাখোঁজ', 'url' => url('/')],
    ['name' => 'ভর্তি বিজ্ঞপ্তি', 'url' => url('/notices')],
]])
@endpush

@section('content')
<h1 class="text-2xl font-bold text-emerald-950">ভর্তি বিজ্ঞপ্তি</h1>
<p class="mt-1 text-sm text-stone-500">অ্যাডমিন-যাচাই করা বিজ্ঞপ্তি এখানে প্রকাশিত হয়।</p>

@if($notices->isEmpty())
    <p class="mt-6 rounded-xl bg-white p-6 text-stone-500 shadow-sm ring-1 ring-stone-100">এখনো কোনো বিজ্ঞপ্তি প্রকাশিত হয়নি।</p>
@else
    <div class="mt-6 space-y-4">
        @foreach($notices as $notice)
            <article class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-100">
                <h2 class="text-lg font-bold text-emerald-950">{{ $notice->title }}</h2>
                <p class="mt-1 text-sm text-stone-500">
                    @if($notice->madrasah)
                        <a href="{{ route('madrasahs.show', $notice->madrasah->slug) }}" class="font-semibold text-emerald-800 underline">{{ $notice->madrasah->name_bn ?? $notice->madrasah->name }}</a> ·
                    @endif
                    @if($notice->publish_date)
                        {{ $notice->publish_date->format('d/m/Y') }}
                    @else
                        {{ $notice->created_at->format('d/m/Y') }}
                    @endif
                </p>
                <p class="mt-3 whitespace-pre-line leading-relaxed">{{ $notice->body }}</p>
            </article>
        @endforeach
    </div>
    <div class="mt-6">{{ $notices->links() }}</div>
@endif
@endsection
