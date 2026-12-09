@extends('layouts.app')

@section('title', __('ui.admin.madrasah_detail_title'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ $madrasah->displayName() }}</h1>
<p class="mt-1 text-sm text-stone-500">
    {{ $madrasah->typeLabel() }}
    @if($madrasah->district) · {{ $madrasah->district->displayName() }} @endif
    @if($madrasah->upazila) · {{ $madrasah->upazila->displayName() }} @endif
    · {{ $madrasah->verified ? __('ui.common.verified') : __('ui.common.not_verified') }}
</p>
<p class="mt-2">
    <a href="{{ route('admin.verification.index') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.admin.back_to_verification') }}</a>
    @if($madrasah->verified)
        · <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="font-semibold text-emerald-800 underline">{{ __('ui.rep.public_profile') }}</a>
    @endif
</p>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.source_and_verification') }}</h2>
    <dl class="mt-2 space-y-1 text-sm text-stone-700">
        <p><span class="font-bold">{{ __('ui.admin.source') }}:</span> {{ $madrasah->source ?? '—' }}</p>
        <p><span class="font-bold">{{ __('ui.admin.last_verified') }}:</span> {{ $madrasah->last_verified_at?->format('d/m/Y') ?? '—' }}</p>
        <p><span class="font-bold">{{ __('ui.admin.last_updated') }}:</span> {{ $madrasah->updated_at->format('d/m/Y H:i') }}</p>
        @if($madrasah->data_notes)<p><span class="font-bold">{{ __('ui.admin.note') }}:</span> {{ $madrasah->data_notes }}</p>@endif
        @if($madrasah->website)
            <p><span class="font-bold">{{ __('ui.profile.website') }}:</span> <a href="{{ $madrasah->website }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $madrasah->website }}</a>
            @if($madrasah->linkCheck)
                — {{ __('ui.admin.link_check') }}: {{ $madrasah->linkCheck->statusLabel() }} ({{ $madrasah->linkCheck->checked_at?->format('d/m/Y H:i') ?? '—' }})
            @endif
            </p>
        @endif
    </dl>
    <div class="mt-3 flex gap-2">
        @if($madrasah->verified)
            <form action="{{ route('admin.madrasahs.unverify', $madrasah) }}" method="POST" class="inline">
                @csrf
                <input type="text" name="notes" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="rounded-lg border border-stone-300 px-3 py-1 text-sm">
                <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.unverify') }}</button>
            </form>
        @else
            <form action="{{ route('admin.madrasahs.verify', $madrasah) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.verify') }}</button>
            </form>
        @endif
    </div>
</section>

{{-- Map coordinates (admin only). A pin needs BOTH values; with
     none there is no pin anywhere — never guess a location. --}}
<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.coordinates_title') }}</h2>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.coordinates_intro') }}</p>
    <p class="mt-2 text-sm"><span class="font-bold">{{ __('ui.admin.coordinates_current') }}:</span>
        {{ $madrasah->hasCoordinates() ? $madrasah->latitude.', '.$madrasah->longitude : '—' }}
        @if($madrasah->coordinates_source) · {{ $madrasah->coordinates_source }} @endif
    </p>
    <form action="{{ route('admin.madrasahs.coordinates', $madrasah) }}" method="POST" class="mt-3 grid gap-2 sm:grid-cols-3">
        @csrf
        <div>
            <label for="coord-lat" class="text-sm font-bold">{{ __('ui.fields.latitude') }} *</label>
            <input id="coord-lat" type="number" name="latitude" value="{{ old('latitude', $madrasah->latitude) }}" step="0.0000001" min="-90" max="90" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('latitude')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="coord-lng" class="text-sm font-bold">{{ __('ui.fields.longitude') }} *</label>
            <input id="coord-lng" type="number" name="longitude" value="{{ old('longitude', $madrasah->longitude) }}" step="0.0000001" min="-180" max="180" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('longitude')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="coord-src" class="text-sm font-bold">{{ __('ui.admin.coordinates_source_label') }}</label>
            <input id="coord-src" type="text" name="coordinates_source" value="{{ old('coordinates_source', $madrasah->coordinates_source) }}" maxlength="255" placeholder="{{ __('ui.admin.coordinates_source_ph') }}" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('coordinates_source')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-3">
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ __('ui.common.save') }}</button>
            <p class="mt-1 text-xs text-stone-500">{{ __('ui.admin.coordinates_intro') }}</p>
        </div>
    </form>
</section>

{{-- Cover image: ONE compressed photo per madrasah (not a gallery).
     Admin-only. Only the madrasah's own verified photo — never a
     stock photo or another madrasah's photo. Uploaded files are
     converted to WebP (max 1200px, ~200 KB) before storing. --}}
<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.cover_title') }}</h2>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.cover_intro') }}</p>
    @if($madrasah->coverImageUrl())
        <img src="{{ $madrasah->coverImageUrl() }}" alt="{{ __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]) }}" width="{{ $madrasah->cover_image_width ?? 1200 }}" height="{{ $madrasah->cover_image_height ?? 800 }}" class="mt-3 max-h-64 rounded-lg object-cover" decoding="async">
        <p class="mt-2 text-xs text-stone-500">{{ $madrasah->cover_image_width }}×{{ $madrasah->cover_image_height }} {{ __('ui.admin.pixels') }} · {{ $madrasah->cover_image_path }}</p>
        <form action="{{ route('admin.madrasahs.cover.destroy', $madrasah) }}" method="POST" class="mt-2 inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.admin.remove_cover') }}</button>
        </form>
    @else
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_cover') }}</p>
    @endif
    <form action="{{ route('admin.madrasahs.cover.store', $madrasah) }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
        @csrf
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" required class="text-sm">
        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.admin.upload_cover') }}</button>
    </form>
    @error('cover')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</section>

{{-- Representatives (Phase 2 portal). The admin links a user to this
     madrasah by email; if no account exists, one is created with the
     password the admin sets here. Public registration stays OFF. --}}
<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.rep_title') }}</h2>
    @if($madrasah->representatives->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_rep') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($madrasah->representatives as $rep)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-stone-50 px-4 py-2 text-sm ring-1 ring-stone-100">
                    <span><span class="font-semibold">{{ $rep->user?->name ?? '' }}</span> — {{ $rep->user?->email ?? '' }} · {{ $rep->statusLabel() }}</span>
                    <form action="{{ route('admin.representatives.destroy', [$madrasah, $rep]) }}" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.remove') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
    <form action="{{ route('admin.representatives.store', $madrasah) }}" method="POST" class="mt-3 grid gap-2 sm:grid-cols-2">
        @csrf
        <div>
            <label for="rep-name" class="text-sm font-bold">{{ __('ui.admin.rep_name') }} *</label>
            <input id="rep-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="rep-email" class="text-sm font-bold">{{ __('ui.admin.rep_email') }} *</label>
            <input id="rep-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="rep-password" class="text-sm font-bold">{{ __('ui.admin.rep_password') }} *</label>
            <input id="rep-password" type="password" name="password" required minlength="8" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="rep-password-confirm" class="text-sm font-bold">{{ __('ui.admin.rep_password_again') }} *</label>
            <input id="rep-password-confirm" type="password" name="password_confirmation" required minlength="8" class="mt-1 w-full rounded-lg border px-3 py-2">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ __('ui.admin.add_rep') }}</button>
            <p class="mt-1 text-xs text-stone-500">{{ __('ui.admin.rep_hint') }}</p>
        </div>
    </form>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.verification_history') }} ({{ \App\Support\Numbers::count($madrasah->verificationHistories->count()) }})</h2>
    @if($madrasah->verificationHistories->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_history') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($madrasah->verificationHistories as $h)
                <li class="rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold">{{ $h->actionLabel() }}</p>
                    <p class="text-sm text-stone-600">{{ $h->user?->name ?? __('ui.common.system') }} · {{ $h->created_at->format('d/m/Y H:i') }}</p>
                    @if($h->notes)<p class="mt-1 text-sm text-stone-600">{{ $h->notes }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
