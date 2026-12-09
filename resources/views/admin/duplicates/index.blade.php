@extends('layouts.app')

@section('title', __('ui.admin.duplicates') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.duplicates_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.duplicates_intro') }}</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

<section class="mt-8">
    @if(empty($pairs))
        <p class="text-sm text-stone-500">{{ __('ui.admin.no_duplicates') }}</p>
    @else
        <p class="text-sm text-stone-600">{{ \App\Support\Numbers::count(count($pairs)) }} {{ __('ui.admin.pairs_found') }}</p>
        <ul class="mt-2 space-y-3">
            @foreach($pairs as $pair)
                @php
                    $reasons = [];
                    if (in_array('name', $pair['reasons'])) $reasons[] = __('ui.admin.reason_name');
                    if (in_array('phone', $pair['reasons'])) $reasons[] = __('ui.admin.reason_phone');
                @endphp
                <li class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 ring-amber-100">
                    <p class="text-sm font-bold text-amber-900">
                        {{ __('ui.admin.reason') }}: {{ implode(__('ui.common.and'), $reasons) }}
                    </p>
                    <p class="mt-1">
                        <a href="{{ route('admin.madrasahs.show', $pair['a']) }}" class="font-semibold text-emerald-900 underline">{{ $pair['a']->displayName() }}</a>
                        <span class="text-sm text-stone-500">({{ $pair['a']->district?->displayName() ?? '' }}{{ $pair['a']->phone ? ' · '.$pair['a']->phone : '' }})</span>
                    </p>
                    <p class="mt-1">
                        <a href="{{ route('admin.madrasahs.show', $pair['b']) }}" class="font-semibold text-emerald-900 underline">{{ $pair['b']->displayName() }}</a>
                        <span class="text-sm text-stone-500">({{ $pair['b']->district?->displayName() ?? '' }}{{ $pair['b']->phone ? ' · '.$pair['b']->phone : '' }})</span>
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
