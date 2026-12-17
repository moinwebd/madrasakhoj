@extends('layouts.app')

@section('title', __('pages.contact.title') . ' | ' . __('ui.site_name'))
@section('meta_description', __('pages.contact.meta_description'))
@section('canonical', route('contact.show'))
@section('og_url', route('contact.show'))

@section('content')
<h1 class="mt-3 text-2xl font-semibold text-emerald-950">{{ __('pages.contact.title') }}</h1>
<p class="mt-4 leading-relaxed">{{ __('pages.contact.intro') }}</p>

<section class="card mt-6 p-6">
    <h2 class="section-title">{{ __('pages.contact.email_heading') }}</h2>
    <ul class="mt-3 space-y-2">
        <li>{{ __('pages.contact.support_label') }}: <a href="mailto:support@madrasakhoj.com" class="text-emerald-800 underline">support@madrasakhoj.com</a></li>
        <li>{{ __('pages.contact.admin_label') }}: <a href="mailto:admin@madrasakhoj.com" class="text-emerald-800 underline">admin@madrasakhoj.com</a></li>
    </ul>
</section>

<section class="card mt-6 p-6">
    <h2 class="section-title">{{ __('pages.contact.facebook_heading') }}</h2>
    <p class="mt-3">{{ __('pages.contact.facebook_text') }}
        <a href="https://www.facebook.com/madrasakhoj.bd" target="_blank" rel="noopener" class="text-emerald-800 underline">facebook.com/madrasakhoj.bd</a>
    </p>
</section>

<section class="card mt-6 p-6">
    <h2 class="section-title">{{ __('pages.contact.quick_heading') }}</h2>
    <ul class="mt-3 list-disc space-y-2 ps-5">
        <li><a href="{{ route('submissions.create') }}" class="text-emerald-800 underline">{{ __('ui.nav.submit_madrasah') }}</a> — {{ __('pages.contact.submit_text') }}</li>
        <li>{{ __('pages.contact.claim_text') }}</li>
    </ul>
</section>
@endsection
