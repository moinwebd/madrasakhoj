@extends('layouts.app')

@section('title', __('pages.contact.title') . ' | ' . __('ui.site_name'))
@section('meta_description', __('pages.contact.meta_description'))
@section('canonical', route('contact.show'))
@section('og_url', route('contact.show'))

@section('content')
<div class="mx-auto max-w-5xl pb-4">
    {{-- Hero --}}
    <section class="card overflow-hidden" style="background:#123F32;border-color:#123F32">
        <div class="p-6 sm:p-10" style="color:#F8F8F3">
            <p class="text-sm font-semibold" style="color:#C59A45">{{ __('ui.site_name') }}</p>
            <h1 class="mt-2 text-3xl font-semibold sm:text-4xl">{{ __('pages.contact.hero_title') }}</h1>
            <p class="mt-3 max-w-2xl leading-relaxed" style="color:#D9E2DA">{{ __('pages.contact.hero_text') }}</p>
        </div>
    </section>

    {{-- Email + Facebook cards --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <section class="card p-6" style="border-color:#E7E9E1">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-full" style="background:#EAF2ED;color:#17634C" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <h2 class="text-lg font-semibold" style="color:#123F32">{{ __('pages.contact.email_card') }}</h2>
            </div>
            <ul class="mt-4 space-y-3">
                @foreach([['support@madrasakhoj.com', __('pages.contact.support_label')], ['admin@madrasakhoj.com', __('pages.contact.admin_label')]] as [$email, $label])
                    <li>
                        <p class="text-sm" style="color:#737D75">{{ $label }}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-2">
                            <a href="mailto:{{ $email }}" class="font-medium underline" style="color:#17634C">{{ $email }}</a>
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card flex flex-col p-6" style="border-color:#E7E9E1">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-full" style="background:#EAF2ED;color:#17634C" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5Z"/></svg>
                </span>
                <h2 class="text-lg font-semibold" style="color:#123F32">{{ __('pages.contact.facebook_card') }}</h2>
            </div>
            <p class="mt-4" style="color:#737D75">{{ __('pages.contact.facebook_text') }}</p>
            <p class="mt-4">
                <a href="https://www.facebook.com/madrasakhoj.bd" target="_blank" rel="noopener" class="btn-primary inline-block">{{ __('pages.contact.facebook_btn') }}</a>
            </p>
        </section>
    </div>

    {{-- Quick links --}}
    <section class="mt-10">
        <h2 class="section-title">{{ __('pages.contact.quick_heading') }}</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <a href="{{ route('submissions.create') }}" class="card card-hover block p-6" style="border-color:#E7E9E1">
                <h3 class="font-semibold" style="color:#123F32">{{ __('pages.contact.quick_submit') }}</h3>
                <p class="mt-1 text-sm" style="color:#737D75">{{ __('pages.contact.quick_submit_text') }}</p>
            </a>
            <a href="{{ route('madrasahs.index') }}" class="card card-hover block p-6" style="border-color:#E7E9E1">
                <h3 class="font-semibold" style="color:#123F32">{{ __('pages.contact.quick_claim') }}</h3>
                <p class="mt-1 text-sm" style="color:#737D75">{{ __('pages.contact.quick_claim_text') }}</p>
            </a>
        </div>
    </section>

    {{-- Form + topics --}}
    <div class="mt-10 grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <section class="card p-6 sm:p-8" style="border-color:#E7E9E1">
            <h2 class="text-xl font-semibold" style="color:#123F32">{{ __('pages.contact.form_title') }}</h2>
            <p class="mt-1 text-sm" style="color:#737D75">{{ __('pages.contact.form_text') }}</p>

            @if(session('status'))
                <p class="mt-4 rounded p-3" style="background:#EAF2ED;color:#123F32" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('contact.store') }}" class="mt-5 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="contact-name" class="field-label">{{ __('pages.contact.form_name') }} <span style="color:#C59A45">*</span></label>
                        <input id="contact-name" name="name" value="{{ old('name') }}" required maxlength="100" class="field" placeholder="{{ __('pages.contact.form_name_ph') }}" @error('name') aria-invalid="true" @enderror>
                        @error('name')<p class="field-hint text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="contact-email" class="field-label">{{ __('pages.contact.form_email') }} <span style="color:#C59A45">*</span></label>
                        <input id="contact-email" type="email" name="email" value="{{ old('email') }}" required maxlength="150" class="field" placeholder="{{ __('pages.contact.form_email_ph') }}" @error('email') aria-invalid="true" @enderror>
                        @error('email')<p class="field-hint text-red-700">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="contact-subject" class="field-label">{{ __('pages.contact.form_subject') }} <span style="color:#C59A45">*</span></label>
                    <input id="contact-subject" name="subject" value="{{ old('subject') }}" required maxlength="150" class="field" placeholder="{{ __('pages.contact.form_subject_ph') }}" @error('subject') aria-invalid="true" @enderror>
                    @error('subject')<p class="field-hint text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="contact-message" class="field-label">{{ __('pages.contact.form_message') }} <span style="color:#C59A45">*</span></label>
                    <textarea id="contact-message" name="message" required maxlength="3000" rows="6" class="field" placeholder="{{ __('pages.contact.form_message_ph') }}" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                    @error('message')<p class="field-hint text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="hidden" aria-hidden="true">
                    <label>Website<input name="website" tabindex="-1" autocomplete="off"></label>
                </div>
                <button type="submit" class="btn-primary inline-flex items-center gap-2">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7Z"/></svg>
                    {{ __('pages.contact.form_send_btn') }}
                </button>
            </form>
        </section>

        <aside class="card h-fit p-6" style="border-color:#E7E9E1;background:#F8F8F3">
            <h2 class="text-lg font-semibold" style="color:#123F32">{{ __('pages.contact.topics_title') }}</h2>
            <ul class="mt-4 space-y-3">
                @foreach(__('pages.contact.topics') as $topic)
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" style="background:#C59A45" aria-hidden="true"></span>
                        <span style="color:#233A31">{{ $topic }}</span>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
</div>

@endsection
