{{--
    Logo & Cover Image (one logo + one cover only, no gallery).
    Uploads go through the existing pending-approval flow: the live
    image never changes on upload — the admin approves first. The
    forms and routes are the same ones the old dashboard used.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.branding_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.branding_heading'))
@section('rep_subtitle', __('ui.rep.branding_intro'))

@section('rep_content')
<div class="grid gap-4 lg:grid-cols-2">
    {{-- Logo --}}
    <section class="card p-4">
        <h2 class="section-title">{{ __('ui.rep.logo_heading') }}</h2>
        @if($madrasah->logoImageUrl())
            <div class="mt-3 flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 ring-1 ring-line">
                <img src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.rep.logo_alt') }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain" decoding="async">
            </div>
        @else
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_logo') }}</p>
        @endif
        @if($pendingLogoRequests->isNotEmpty())
            <p class="mt-2 text-sm text-amber-800">{{ __('ui.rep.logo_pending', ['date' => $pendingLogoRequests->first()->created_at->format('d/m/Y')]) }}</p>
            <form action="{{ route('rep.logo-requests.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm">{{ __('ui.rep.cancel_request') }}</button>
            </form>
        @endif
        <form action="{{ route('rep.logo-requests.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required class="text-sm">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.rep.logo_request_btn') }}</button>
        </form>
        <p class="field-hint">{{ __('ui.rep.logo_hint') }}</p>
        @error('logo')<p class="field-error">{{ $message }}</p>@enderror
    </section>

    {{-- Cover image --}}
    <section class="card p-4">
        <h2 class="section-title">{{ __('ui.rep.cover_heading') }}</h2>
        @if($madrasah->coverImageUrl())
            <img src="{{ $madrasah->coverImageUrl() }}" alt="{{ __('ui.rep.cover_alt') }}" width="{{ $madrasah->cover_image_width ?? 1200 }}" height="{{ $madrasah->cover_image_height ?? 800 }}" class="mt-3 max-h-48 w-full rounded-lg object-cover" decoding="async">
        @else
            <p class="mt-2 text-sm text-stone-500">{{ __('ui.rep.no_cover') }}</p>
        @endif
        @if($pendingCoverRequests->isNotEmpty())
            <p class="mt-2 text-sm text-amber-800">{{ __('ui.rep.cover_pending', ['date' => $pendingCoverRequests->first()->created_at->format('d/m/Y')]) }}</p>
            <form action="{{ route('rep.cover-requests.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger btn-sm">{{ __('ui.rep.cancel_request') }}</button>
            </form>
        @endif
        <form action="{{ route('rep.cover-requests.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" required class="text-sm">
            <button type="submit" class="btn-primary btn-sm">{{ __('ui.rep.cover_request_btn') }}</button>
        </form>
        <p class="field-hint">{{ __('ui.rep.cover_hint') }}</p>
        @error('cover')<p class="field-error">{{ $message }}</p>@enderror
    </section>
</div>
@endsection
