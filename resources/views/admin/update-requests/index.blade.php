@extends('layouts.app')

@section('title', __('ui.admin.update_requests_title') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.update_requests_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.update_requests_intro') }}</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

@php
    // Display a stored value: booleans as হ্যাঁ/না (Yes/No), gender/level
    // codes as their labels, everything else as stored.
    $showVal = function ($field, $value) {
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? __('ui.common.yes') : __('ui.common.no');
        }
        if ($field === 'gender' && isset(\App\Models\Madrasah::GENDERS[$value])) {
            return __('ui.genders.'.$value);
        }
        if ($field === 'level' && isset(\App\Models\Madrasah::LEVELS[$value])) {
            return __('ui.levels.'.$value);
        }

        return $value;
    };
@endphp

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.pending_heading') }} ({{ \App\Support\Numbers::count($pending->count()) }})</h2>
    @if($pending->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_pending') }}</p>
    @else
        <ul class="mt-2 space-y-4">
            @foreach($pending as $r)
                <li class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
                    <p class="font-bold text-emerald-950">{{ $r->madrasah->displayName() }}</p>
                    <p class="text-sm text-stone-500">{{ $r->user?->name ?? '' }} · {{ $r->created_at->format('d/m/Y H:i') }}</p>
                    <table class="mt-3 w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-stone-500">
                                <th class="py-1 pr-2">{{ __('ui.admin.field_col') }}</th>
                                <th class="py-1 pr-2">{{ __('ui.admin.current_col') }}</th>
                                <th class="py-1">{{ __('ui.admin.new_col') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($r->changes ?? [] as $field => $new)
                                <tr class="border-b border-stone-100 align-top">
                                    <td class="py-1 pr-2 font-bold">{{ $labels[$field] ?? $field }}</td>
                                    <td class="py-1 pr-2 whitespace-pre-line">{{ $showVal($field, $r->madrasah->{$field}) }}</td>
                                    <td class="py-1 whitespace-pre-line">{{ $showVal($field, $new) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <form action="{{ route('admin.update-requests.approve', $r) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.approve') }}</button>
                        </form>
                        <form action="{{ route('admin.update-requests.reject', $r) }}" method="POST" class="inline">
                            @csrf
                            <input type="text" name="admin_notes" placeholder="{{ __('ui.admin.reject_reason_ph') }}" class="rounded-lg border border-stone-300 px-3 py-1 text-sm">
                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.reject') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.recent_decisions') }}</h2>
    @if($decided->isEmpty())
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_decisions') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($decided as $r)
                <li class="rounded-lg bg-white px-4 py-2 text-sm shadow-sm ring-1 ring-stone-100">
                    <span class="font-semibold">{{ $r->madrasah->displayName() }}</span>
                    — {{ $r->statusLabel() }} · {{ $r->reviewedBy?->name ?? '' }} · {{ $r->reviewed_at?->format('d/m/Y H:i') ?? '' }}
                    @if($r->admin_notes)<p class="mt-1 text-stone-600">{{ $r->admin_notes }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
