{{--
    Logo & Cover Image (one logo + one cover only, no gallery).
    Direct uploads (Moin, 10 Dec 2026): no admin approval — an
    upload replaces the live image, capped at 200 KB. The preview
    area always renders (image, or a clean empty placeholder);
    picking a file shows it in the preview before upload (app.js,
    data-preview-for) — the form still works without JavaScript,
    showing the uploaded image after the page reloads.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.branding_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.branding_heading'))
@section('rep_subtitle', __('ui.rep.branding_intro'))

@section('rep_content')
<div class="grid gap-4 lg:grid-cols-2">
    {{-- Logo --}}
    <section class="card-flat p-4 sm:p-5">
        <h2 class="group-title">{{ __('ui.rep.logo_heading') }}</h2>

        {{-- Preview: always rendered, image or clean placeholder --}}
        <div class="mt-3 flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl bg-stone-50 ring-1 ring-line">
            @if($madrasah->logoImageUrl())
                <img data-preview-img="logo" src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.rep.logo_alt') }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain p-1.5" decoding="async">
                <span data-preview-empty="logo" class="hidden px-2 text-center text-xs text-stone-400">{{ __('ui.rep.no_logo') }}</span>
            @else
                <img data-preview-img="logo" alt="" class="hidden h-full w-full object-contain p-1.5" decoding="async">
                <span data-preview-empty="logo" class="px-2 text-center text-xs text-stone-400">{{ __('ui.rep.no_logo') }}</span>
            @endif
        </div>

        @if($madrasah->logoImageUrl())
            <form action="{{ route('rep.logo-requests.destroy', $madrasah) }}" method="POST" class="mt-3" data-confirm="{{ __('ui.rep.logo_remove_confirm') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-outline-danger btn-sm">{{ __('ui.rep.remove_logo') }}</button>
            </form>
        @endif

        <form action="{{ route('rep.logo-requests.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="upload-box mt-3">
            @csrf
            <label for="rep-logo-upload" class="sr-only">{{ __('ui.rep.logo_heading') }}</label>
            <input type="file" id="rep-logo-upload" name="logo" accept="image/jpeg,image/png,image/webp" required data-preview-for="logo"
                   class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white hover:file:bg-emerald-800">
            <p class="field-hint">{{ __('ui.rep.logo_hint') }}</p>
            @error('logo')<p class="field-error">{{ $message }}</p>@enderror
            <button type="submit" class="btn-primary btn-sm mt-3">{{ __('ui.rep.logo_upload_btn') }}</button>
        </form>
    </section>

    {{-- Cover image --}}
    <section class="card-flat p-4 sm:p-5">
        <h2 class="group-title">{{ __('ui.rep.cover_heading') }}</h2>

        {{-- Preview: always rendered, image or clean placeholder --}}
        <div class="mt-3 flex aspect-[16/9] w-full items-center justify-center overflow-hidden rounded-xl bg-stone-50 ring-1 ring-line">
            @if($madrasah->coverImageUrl())
                <img data-preview-img="cover" src="{{ $madrasah->coverImageUrl() }}" alt="{{ __('ui.rep.cover_alt') }}" width="{{ $madrasah->cover_image_width ?? 1200 }}" height="{{ $madrasah->cover_image_height ?? 800 }}" class="h-full w-full object-cover" decoding="async">
                <span data-preview-empty="cover" class="hidden px-3 text-center text-sm text-stone-400">{{ __('ui.rep.no_cover') }}</span>
            @else
                <img data-preview-img="cover" alt="" class="hidden h-full w-full object-cover" decoding="async">
                <span data-preview-empty="cover" class="px-3 text-center text-sm text-stone-400">{{ __('ui.rep.no_cover') }}</span>
            @endif
        </div>

        @if($madrasah->coverImageUrl())
            <form action="{{ route('rep.cover-requests.destroy', $madrasah) }}" method="POST" class="mt-3" data-confirm="{{ __('ui.rep.cover_remove_confirm') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-outline-danger btn-sm">{{ __('ui.rep.remove_cover') }}</button>
            </form>
        @endif

        <form action="{{ route('rep.cover-requests.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="upload-box mt-3">
            @csrf
            <label for="rep-cover-upload" class="sr-only">{{ __('ui.rep.cover_heading') }}</label>
            <input type="file" id="rep-cover-upload" name="cover" accept="image/jpeg,image/png,image/webp" required data-preview-for="cover"
                   class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white hover:file:bg-emerald-800">
            <p class="field-hint">{{ __('ui.rep.cover_hint') }}</p>
            @error('cover')<p class="field-error">{{ $message }}</p>@enderror
            <button type="submit" class="btn-primary btn-sm mt-3">{{ __('ui.rep.cover_upload_btn') }}</button>
        </form>
    </section>
</div>
@endsection
