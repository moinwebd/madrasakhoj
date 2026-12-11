{{--
    Madrasah Information (read-only). Shows the rep's own madrasah
    as it appears publicly: cover banner with the overlapping logo,
    name, badges and the full details below. Nothing here edits
    anything — the Edit button opens the update-request form, and
    changes apply only after the admin approves them.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.info_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.info_heading'))
@section('rep_subtitle', __('ui.rep.info_intro', ['name' => $madrasah->displayName()]))

@section('rep_content')
@php
    $dash = '—';
    $rows = [
        [__('ui.fields.name'), $madrasah->displayName(), false],
        [__('ui.fields.type'), $madrasah->typeLabel(), false],
        [__('ui.fields.gender'), $madrasah->genderLabel() ?? $dash, false],
        [__('ui.fields.level'), $madrasah->levelLabel() ?? $dash, false],
        [__('ui.fields.address'), $madrasah->address ?? $dash, false],
        [__('ui.fields.phone'), $madrasah->phone ?? $dash, true],
        [__('ui.fields.email'), $madrasah->email ?? $dash, true],
        [__('ui.fields.website'), $madrasah->website ?? $dash, true],
        [__('ui.fields.founded_year'), $madrasah->founded_year ? \App\Support\Numbers::format($madrasah->founded_year) : $dash, false],
        [__('ui.fields.muhtamim'), $madrasah->muhtamim ?? $dash, false],
        [__('ui.fields.teachers_count'), $madrasah->teachers_count !== null ? \App\Support\Numbers::format($madrasah->teachers_count) : $dash, false],
        [__('ui.fields.students_count'), $madrasah->students_count !== null ? \App\Support\Numbers::format($madrasah->students_count) : $dash, false],
        [__('ui.fields.admission_open'), $madrasah->admission_open ? __('ui.common.yes') : __('ui.common.no'), false],
        [__('ui.fields.residential'), $madrasah->residential ? __('ui.common.yes') : __('ui.common.no'), false],
        [__('ui.common.status'), $madrasah->verified ? __('ui.common.verified') : __('ui.common.not_verified'), false],
    ];
    $texts = [
        [__('ui.fields.departments'), $madrasah->departments],
        [__('ui.fields.facilities'), $madrasah->facilities],
        [__('ui.fields.boards'), $madrasah->boards],
        [__('ui.fields.description'), $madrasah->description],
        [__('ui.fields.admission_info'), $madrasah->admission_info],
    ];
@endphp

{{-- Institution header: cover banner + overlapping logo (same
     pattern as the public profile). No cover → a solid branded
     emerald band, never a generic photo. No logo → the default
     institutional icon, never a fake official logo. --}}
<article class="card overflow-hidden">
    <div class="relative">
        @if($madrasah->coverImageUrl())
            @include('partials.content-image', ['src' => $madrasah->coverImageUrl(), 'alt' => __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]), 'width' => $madrasah->cover_image_width ?? 1200, 'height' => $madrasah->cover_image_height ?? 800, 'class' => 'aspect-[16/7] w-full object-cover sm:aspect-[16/5]', 'lazy' => false, 'fetchpriority' => 'high'])
        @else
            <div class="flex aspect-[16/7] w-full items-center justify-center bg-emerald-900 sm:aspect-[16/5]" role="img" aria-label="{{ __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]) }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="currentColor" class="h-20 w-20 text-white/10 sm:h-28 sm:w-28" aria-hidden="true"><path d="M32 4c.8 2.6 3.4 4.4 3.4 7H28.6C28.6 8.4 31.2 6.6 32 4zM32 13c-8.2 4.2-14 9.4-14 16.4h28C46 22.4 40.2 17.2 32 13zM13 31h38v21a2 2 0 0 1-2 2H15a2 2 0 0 1-2-2V31zM6 19h4v33H6V19zm48 0h4v33h-4V19zM28 40a4 4 0 0 1 8 0v12h-8V40z"/></svg>
            </div>
        @endif
        <div class="absolute bottom-0 left-4 translate-y-1/2 sm:left-6">
            <div class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 shadow-md ring-1 ring-line sm:h-28 sm:w-28">
                @if($madrasah->logoImageUrl())
                    <img src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.rep.logo_alt') }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain" decoding="async">
                @else
                    @include('partials.default-logo-icon', ['class' => 'h-11 w-11 text-emerald-800 sm:h-16 sm:w-16'])
                @endif
            </div>
        </div>
    </div>
    <div class="p-5 pt-14 sm:p-6 sm:pt-18">
        <div class="flex flex-wrap gap-1.5">
            <span class="badge-type">{{ $madrasah->typeLabel() }}</span>
            @if($madrasah->levelLabel())
                <span class="badge-level">{{ $madrasah->levelLabel() }}</span>
            @endif
            @if($madrasah->genderLabel())
                <span class="badge-gender">{{ $madrasah->genderLabel() }}</span>
            @endif
            @if($madrasah->residential)
                <span class="badge-soft">{{ __('ui.fields.residential') }}</span>
            @endif
            @if($madrasah->admission_open)
                <span class="badge-admission">{{ __('ui.common.admission_open') }}</span>
            @endif
            @if($madrasah->verified)
                <span class="badge-verified">{{ __('ui.common.verified') }}</span>
            @else
                <span class="badge-pending">{{ __('ui.common.not_verified') }}</span>
            @endif
        </div>
        <h2 class="mt-3 text-xl font-semibold text-emerald-950 sm:text-2xl">{{ $madrasah->displayName() }}</h2>
        @if($madrasah->secondaryName())
            <p class="mt-0.5 font-english text-sm text-stone-500">{{ $madrasah->secondaryName() }}</p>
        @endif
        <p class="mt-1 text-sm text-stone-500">
            @if($madrasah->division){{ $madrasah->division->displayName() }} @endif
            @if($madrasah->district) · {{ $madrasah->district->displayName() }} @endif
            @if($madrasah->upazila) · {{ $madrasah->upazila->displayName() }} @endif
            @if($madrasah->union) · {{ $madrasah->union->displayName() }} @endif
            @if($madrasah->village) · {{ $madrasah->village->displayName() }} @endif
        </p>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="btn-outline btn-sm">{{ __('ui.rep.view_profile') }}</a>
            <a href="{{ route('rep.update-requests.create', $madrasah) }}" class="btn-primary btn-sm">{{ __('ui.rep.edit_profile') }}</a>
        </div>
    </div>
</article>

{{-- Details: two columns on desktop, one on mobile. --}}
<section class="card-flat mt-4 p-4 sm:p-5" aria-label="{{ __('ui.rep.info_heading') }}">
    <h3 class="group-title">{{ __('ui.rep.group_basic') }}</h3>
    <dl class="mt-3 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
        @foreach($rows as [$label, $value, $latin])
            <div>
                <dt class="text-xs font-bold tracking-wide text-stone-500 uppercase">{{ $label }}</dt>
                <dd @class(['mt-1 text-emerald-950', 'font-english break-all' => $latin])>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</section>

{{-- Longer texts: two columns on desktop, one on mobile. Empty
     sections show a clean placeholder, never a blank card. --}}
<div class="mt-4 grid gap-4 lg:grid-cols-2">
    @foreach($texts as [$label, $value])
        <section class="card-flat p-4 sm:p-5">
            <h3 class="group-title">{{ $label }}</h3>
            @if($value)
                <p class="mt-2 text-sm whitespace-pre-line text-stone-700">{{ $value }}</p>
            @else
                <p class="mt-2 text-sm text-stone-500">{{ $dash }}</p>
            @endif
        </section>
    @endforeach
</div>
@endsection
