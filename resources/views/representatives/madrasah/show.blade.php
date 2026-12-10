{{--
    Madrasah Information (read-only). Shows the rep's own madrasah
    as it appears publicly. Nothing here edits anything — the Edit
    button opens the update-request form, and changes apply only
    after the admin approves them.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.info_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.info_heading'))
@section('rep_subtitle', __('ui.rep.info_intro', ['name' => $madrasah->displayName()]))

@section('rep_content')
@php
    $dash = '—';
    $rows = [
        [__('ui.fields.name'), $madrasah->displayName()],
        [__('ui.fields.type'), $madrasah->typeLabel()],
        [__('ui.fields.gender'), $madrasah->genderLabel() ?? $dash],
        [__('ui.fields.level'), $madrasah->levelLabel() ?? $dash],
        [__('ui.fields.address'), $madrasah->address ?? $dash],
        [__('ui.fields.phone'), $madrasah->phone ?? $dash],
        [__('ui.fields.email'), $madrasah->email ?? $dash],
        [__('ui.fields.website'), $madrasah->website ?? $dash],
        [__('ui.fields.founded_year'), $madrasah->founded_year ? \App\Support\Numbers::format($madrasah->founded_year) : $dash],
        [__('ui.fields.muhtamim'), $madrasah->muhtamim ?? $dash],
        [__('ui.fields.teachers_count'), $madrasah->teachers_count !== null ? \App\Support\Numbers::format($madrasah->teachers_count) : $dash],
        [__('ui.fields.students_count'), $madrasah->students_count !== null ? \App\Support\Numbers::format($madrasah->students_count) : $dash],
        [__('ui.fields.admission_open'), $madrasah->admission_open ? __('ui.common.yes') : __('ui.common.no')],
        [__('ui.fields.residential'), $madrasah->residential ? __('ui.common.yes') : __('ui.common.no')],
        [__('ui.common.status'), $madrasah->verified ? __('ui.common.verified') : __('ui.common.not_verified')],
    ];
    $texts = [
        [__('ui.fields.departments'), $madrasah->departments],
        [__('ui.fields.facilities'), $madrasah->facilities],
        [__('ui.fields.boards'), $madrasah->boards],
        [__('ui.fields.description'), $madrasah->description],
        [__('ui.fields.admission_info'), $madrasah->admission_info],
    ];
@endphp

<div class="card p-4">
    <div class="flex flex-wrap items-start gap-4">
        @if($madrasah->logoImageUrl())
            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 ring-1 ring-line">
                <img src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.rep.logo_alt') }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain" decoding="async">
            </div>
        @endif
        <div class="min-w-0">
            <h2 class="text-lg font-semibold text-emerald-950">{{ $madrasah->displayName() }}</h2>
            <p class="mt-1 text-sm text-stone-500">
                {{ $madrasah->typeLabel() }}
                @if($madrasah->division) · {{ $madrasah->division->displayName() }} @endif
                @if($madrasah->district) · {{ $madrasah->district->displayName() }} @endif
                @if($madrasah->upazila) · {{ $madrasah->upazila->displayName() }} @endif
            </p>
            <p class="mt-2">
                @if($madrasah->verified)
                    <span class="badge-verified">{{ __('ui.common.verified') }}</span>
                @else
                    <span class="badge-pending">{{ __('ui.common.not_verified') }}</span>
                @endif
            </p>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="btn-outline btn-sm">{{ __('ui.rep.view_profile') }}</a>
        <a href="{{ route('rep.update-requests.create', $madrasah) }}" class="btn-primary btn-sm">{{ __('ui.rep.edit_profile') }}</a>
    </div>
</div>

<div class="mt-4 card p-4">
    <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
        @foreach($rows as [$label, $value])
            <div>
                <dt class="font-bold text-stone-500">{{ $label }}</dt>
                <dd class="mt-0.5 text-emerald-950">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</div>

@foreach($texts as [$label, $value])
    <div class="mt-4 card p-4">
        <h3 class="section-title">{{ $label }}</h3>
        @if($value)
            <p class="mt-2 text-sm whitespace-pre-line text-stone-700">{{ $value }}</p>
        @else
            <p class="mt-2 text-sm text-stone-500">{{ $dash }}</p>
        @endif
    </div>
@endforeach
@endsection
