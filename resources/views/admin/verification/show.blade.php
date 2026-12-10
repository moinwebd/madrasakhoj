@extends('layouts.admin')

@section('title', __('ui.admin.madrasah_detail_title'))
@section('admin_heading', $madrasah->displayName())
@section('content')
<div class="flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold text-emerald-950">{{ $madrasah->displayName() }}</h1>
        <p class="page-sub">
            {{ $madrasah->typeLabel() }}
            @if($madrasah->district) · {{ $madrasah->district->displayName() }} @endif
            @if($madrasah->upazila) · {{ $madrasah->upazila->displayName() }} @endif
        </p>
    </div>
    <span class="flex items-center gap-2">
        @if($madrasah->verified)
            <span class="badge-verified">{{ __('ui.common.verified') }}</span>
            <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="link text-sm">{{ __('ui.rep.public_profile') }}</a>
        @else
            <span class="badge-pending">{{ __('ui.common.not_verified') }}</span>
        @endif
    </span>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.source_and_verification') }}</h2>
            <dl class="mt-2 space-y-1 text-sm text-stone-700">
                <p><span class="font-bold">{{ __('ui.admin.source') }}:</span> {{ $madrasah->source ?? '—' }}</p>
                <p><span class="font-bold">{{ __('ui.admin.last_verified') }}:</span> {{ $madrasah->last_verified_at?->format('d/m/Y') ?? '—' }}</p>
                <p><span class="font-bold">{{ __('ui.admin.last_updated') }}:</span> {{ $madrasah->updated_at->format('d/m/Y H:i') }}</p>
                @if($madrasah->data_notes)<p><span class="font-bold">{{ __('ui.admin.note') }}:</span> {{ $madrasah->data_notes }}</p>@endif
                @if($madrasah->website)
                    <p><span class="font-bold">{{ __('ui.profile.website') }}:</span> <a href="{{ $madrasah->website }}" target="_blank" rel="noopener" class="link">{{ $madrasah->website }}</a>
                    @if($madrasah->linkCheck)
                        — {{ __('ui.admin.link_check') }}: {{ $madrasah->linkCheck->statusLabel() }} ({{ $madrasah->linkCheck->checked_at?->format('d/m/Y H:i') ?? '—' }})
                    @endif
                    </p>
                @endif
            </dl>
            <div class="mt-3 flex gap-2">
                @if($madrasah->verified)
                    <form action="{{ route('admin.madrasahs.unverify', $madrasah) }}" method="POST" class="inline-flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="text" name="notes" aria-label="{{ __('ui.admin.reject_reason_ph') }}" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="field w-auto py-1.5 text-sm">
                        <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.unverify') }}</button>
                    </form>
                @else
                    <form action="{{ route('admin.madrasahs.verify', $madrasah) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.verify') }}</button>
                    </form>
                @endif
            </div>
        </section>

        {{-- Map coordinates (admin only). A pin needs BOTH values; with
             none there is no pin anywhere — never guess a location. --}}
        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.coordinates_title') }}</h2>
            <p class="page-sub">{{ __('ui.admin.coordinates_intro') }}</p>
            <p class="mt-2 text-sm"><span class="font-bold">{{ __('ui.admin.coordinates_current') }}:</span>
                {{ $madrasah->hasCoordinates() ? $madrasah->latitude.', '.$madrasah->longitude : '—' }}
                @if($madrasah->coordinates_source) · {{ $madrasah->coordinates_source }} @endif
            </p>
            <form action="{{ route('admin.madrasahs.coordinates', $madrasah) }}" method="POST" class="mt-3 grid gap-2 sm:grid-cols-3">
                @csrf
                <div>
                    <label for="coord-lat" class="field-label">{{ __('ui.fields.latitude') }} *</label>
                    <input id="coord-lat" type="number" name="latitude" value="{{ old('latitude', $madrasah->latitude) }}" step="0.0000001" min="-90" max="90" class="field">
                    @error('latitude')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="coord-lng" class="field-label">{{ __('ui.fields.longitude') }} *</label>
                    <input id="coord-lng" type="number" name="longitude" value="{{ old('longitude', $madrasah->longitude) }}" step="0.0000001" min="-180" max="180" class="field">
                    @error('longitude')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="coord-src" class="field-label">{{ __('ui.admin.coordinates_source_label') }}</label>
                    <input id="coord-src" type="text" name="coordinates_source" value="{{ old('coordinates_source', $madrasah->coordinates_source) }}" maxlength="255" placeholder="{{ __('ui.admin.coordinates_source_ph') }}" class="field">
                    @error('coordinates_source')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="btn-primary btn-sm">{{ __('ui.common.save') }}</button>
                    <p class="field-hint">{{ __('ui.admin.coordinates_intro') }}</p>
                </div>
            </form>
        </section>

        {{-- Cover image: ONE compressed photo per madrasah (not a gallery).
             Admin-only. Only the madrasah's own verified photo — never a
             stock photo or another madrasah's photo. Uploaded files are
             converted to WebP (max 1200px, ~200 KB) before storing. --}}
        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.cover_title') }}</h2>
            <p class="page-sub">{{ __('ui.admin.cover_intro') }}</p>
            @if($madrasah->coverImageUrl())
                <img src="{{ $madrasah->coverImageUrl() }}" alt="{{ __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]) }}" width="{{ $madrasah->cover_image_width ?? 1200 }}" height="{{ $madrasah->cover_image_height ?? 800 }}" class="mt-3 max-h-64 rounded-lg object-cover" decoding="async">
                <p class="mt-2 text-xs text-stone-500">{{ $madrasah->cover_image_width }}×{{ $madrasah->cover_image_height }} {{ __('ui.admin.pixels') }} · {{ $madrasah->cover_image_path }}</p>
                <form action="{{ route('admin.madrasahs.cover.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger btn-sm">{{ __('ui.admin.remove_cover') }}</button>
                </form>
            @else
                <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_cover') }}</p>
            @endif
            <form action="{{ route('admin.madrasahs.cover.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
                @csrf
                <label for="cover-upload" class="sr-only">{{ __('ui.admin.cover_title') }}</label>
                <input type="file" id="cover-upload" name="cover" accept="image/jpeg,image/png,image/webp" required class="text-sm">
                <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.upload_cover') }}</button>
            </form>
            @error('cover')<p class="field-error">{{ $message }}</p>@enderror
        </section>

        {{-- Madrasah logo: ONE logo per madrasah (not a gallery).
             Admin-only. Only the madrasah's own logo — never a stock
             image or another madrasah's logo. Converted to WebP
             (max 512px, ~200 KB, transparency preserved). --}}
        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.logo_title') }}</h2>
            <p class="page-sub">{{ __('ui.admin.logo_intro') }}</p>
            @if($madrasah->logoImageUrl())
                <div class="mt-3 flex h-28 w-28 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 ring-1 ring-line">
                    <img src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.listing.logo_alt', ['name' => $madrasah->displayName()]) }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain" decoding="async">
                </div>
                <p class="mt-2 text-xs text-stone-500">{{ $madrasah->logo_image_width }}×{{ $madrasah->logo_image_height }} {{ __('ui.admin.pixels') }} · {{ $madrasah->logo_image_path }}</p>
                <form action="{{ route('admin.madrasahs.logo.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger btn-sm">{{ __('ui.admin.remove_logo') }}</button>
                </form>
            @else
                <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_logo') }}</p>
            @endif
            <form action="{{ route('admin.madrasahs.logo.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
                @csrf
                <label for="logo-upload" class="sr-only">{{ __('ui.admin.logo_title') }}</label>
                <input type="file" id="logo-upload" name="logo" accept="image/jpeg,image/png,image/webp" required class="text-sm">
                <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.upload_logo') }}</button>
            </form>
            @error('logo')<p class="field-error">{{ $message }}</p>@enderror
        </section>
    </div>

    <div class="space-y-6">
        {{-- Representatives (Phase 2 portal). The admin links a user to this
             madrasah by email; if no account exists, one is created with the
             password the admin sets here. Public registration stays OFF. --}}
        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.rep_title') }}</h2>
            @if($madrasah->representatives->isEmpty())
                <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_rep') }}</p>
            @else
                <ul class="mt-3 space-y-2">
                    @foreach($madrasah->representatives as $rep)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-stone-50 px-4 py-2 text-sm ring-1 ring-line">
                            <span><span class="font-semibold">{{ $rep->user?->name ?? '' }}</span> — {{ $rep->user?->email ?? '' }} · {{ $rep->statusLabel() }}</span>
                            <form action="{{ route('admin.representatives.destroy', [$madrasah, $rep]) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger btn-sm">{{ __('ui.common.remove') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form action="{{ route('admin.representatives.store', $madrasah) }}" method="POST" class="mt-4 grid gap-3">
                @csrf
                <div>
                    <label for="rep-name" class="field-label">{{ __('ui.admin.rep_name') }} *</label>
                    <input id="rep-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="field">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rep-email" class="field-label">{{ __('ui.admin.rep_email') }} *</label>
                    <input id="rep-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="field">
                    @error('email')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rep-password" class="field-label">{{ __('ui.admin.rep_password') }} *</label>
                    <div class="relative">
                        <input id="rep-password" type="password" name="password" required minlength="8" class="field pr-11">
                        @include('partials.password-toggle')
                    </div>
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rep-password-confirm" class="field-label">{{ __('ui.admin.rep_password_again') }} *</label>
                    <div class="relative">
                        <input id="rep-password-confirm" type="password" name="password_confirmation" required minlength="8" class="field pr-11">
                        @include('partials.password-toggle')
                    </div>
                </div>
                <div>
                    <button type="submit" class="btn-primary btn-sm">{{ __('ui.admin.add_rep') }}</button>
                    <p class="field-hint">{{ __('ui.admin.rep_hint') }}</p>
                </div>
            </form>
        </section>

        <section class="card p-5">
            <h2 class="section-title">{{ __('ui.admin.verification_history') }} ({{ \App\Support\Numbers::count($madrasah->verificationHistories->count()) }})</h2>
            @if($madrasah->verificationHistories->isEmpty())
                @include('admin.partials.empty-state', ['text' => __('ui.admin.no_history')])
            @else
                <ul class="timeline mt-4">
                    @foreach($madrasah->verificationHistories as $h)
                        <li class="timeline-item">
                            <p class="text-sm font-semibold text-emerald-950">{{ $h->actionLabel() }}</p>
                            <p class="text-xs text-stone-600">{{ $h->user?->name ?? __('ui.common.system') }} · {{ $h->created_at->format('d/m/Y H:i') }}</p>
                            @if($h->notes)<p class="mt-1 text-sm text-stone-600">{{ $h->notes }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
