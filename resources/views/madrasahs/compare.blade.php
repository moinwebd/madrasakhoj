@extends('layouts.app')

{{-- Comparison (Phase 3): side-by-side table for 2-3 verified madrasahs.
     A missing value is shown as "—" — never invented. --}}
@php
    // Boolean casts turn null into false, so read the raw value to tell
    // "unknown" apart from "no".
    $boolLabel = function ($madrasah, $field) {
        $raw = $madrasah->getAttributes()[$field] ?? null;
        if ($raw === null) {
            return '—';
        }
        return (bool) $raw ? __('ui.common.yes') : __('ui.common.no');
    };
    $rows = [
        'type' => fn ($m) => $m->typeLabel(),
        'district' => fn ($m) => $m->district?->displayName() ?? '—',
        'division' => fn ($m) => $m->division ? $m->division->displayName() . ' ' . __('ui.location.division_suffix') : '—',
        'upazila' => fn ($m) => $m->upazila?->displayName() ?? '—',
        'founded' => fn ($m) => $m->founded_year ? \App\Support\Numbers::format($m->founded_year) : '—',
        'students' => fn ($m) => $m->students_count ? \App\Support\Numbers::format($m->students_count) : '—',
        'teachers' => fn ($m) => $m->teachers_count ? \App\Support\Numbers::format($m->teachers_count) : '—',
        'gender' => fn ($m) => $m->genderLabel() ?? '—',
        'level' => fn ($m) => $m->levelLabel() ?? '—',
        'residential' => fn ($m) => $boolLabel($m, 'residential'),
        'admission' => fn ($m) => $boolLabel($m, 'admission_open'),
        'rating' => fn ($m) => ($avg = $m->averageRating()) !== null
            ? \App\Support\Numbers::format(number_format($avg, 1)) . ' (' . trans_choice('ui.counts.reviews', $m->approvedReviewsCount(), ['count' => \App\Support\Numbers::format($m->approvedReviewsCount())]) . ')'
            : '—',
        'phone' => fn ($m) => $m->phone ?? '—',
        'website' => fn ($m) => $m->website ?? '—',
    ];
@endphp
@section('title', __('ui.compare.title'))
@section('meta_description', __('ui.compare.meta'))
@section('content')
<a href="{{ route('madrasahs.index') }}" class="text-sm text-emerald-800 underline">{{ __('ui.profile.back') }}</a>

<h1 class="mt-3 text-2xl font-bold text-emerald-950">{{ __('ui.compare.heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.compare.note') }}</p>

<div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-100">
    <table class="w-full min-w-[520px] text-left text-sm">
        <thead>
            <tr class="border-b border-stone-100">
                <th class="px-4 py-3 font-bold text-stone-500"></th>
                @foreach($madrasahs as $madrasah)
                    <th class="px-4 py-3">
                        <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="font-bold text-emerald-800 underline">{{ $madrasah->displayName() }}</a>
                        @if($madrasah->secondaryName())
                            <span class="block text-xs font-normal text-stone-500">{{ $madrasah->secondaryName() }}</span>
                        @endif
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $key => $value)
                <tr class="border-b border-stone-50 last:border-0">
                    <th class="px-4 py-3 font-bold text-stone-500">{{ __('ui.compare.row_'.$key) }}</th>
                    @foreach($madrasahs as $madrasah)
                        <td class="px-4 py-3">
                            @if($key === 'website' && $madrasah->website)
                                <a href="{{ $madrasah->website }}" target="_blank" rel="noopener" class="text-emerald-800 underline">{{ $madrasah->website }}</a>
                            @else
                                {{ $value($madrasah) }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<p class="mt-4 text-sm text-stone-500">{{ __('ui.compare.more') }} <a href="{{ route('madrasahs.index') }}" class="text-emerald-800 underline">{{ __('ui.compare.more_link') }}</a></p>
@endsection
