@extends('layouts.app')

@section('title', __('ui.admin.import_preview_title') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.import_preview_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.import_preview_intro') }}</p>

@php
    $validCount = collect($rows)->filter(fn ($r) => $r['errors'] === [] && $r['duplicates'] === [])->count();
@endphp
<p class="mt-2 text-sm text-stone-600">{{ __('ui.admin.rows_total', ['total' => \App\Support\Numbers::format(count($rows)), 'valid' => \App\Support\Numbers::format($validCount)]) }}</p>

<form action="{{ route('admin.import.confirm') }}" method="POST">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="mt-4 space-y-3">
        @foreach($rows as $row)
            @php $ok = $row['errors'] === [] && $row['duplicates'] === []; @endphp
            <div class="rounded-lg bg-white px-4 py-3 shadow-sm ring-1 {{ $ok ? 'ring-stone-100' : 'ring-amber-200 bg-amber-50/50' }}">
                <label class="flex items-start gap-2">
                    <input type="checkbox" name="rows[]" value="{{ $row['index'] }}" {{ $ok ? 'checked' : '' }} class="mt-1">
                    <span>
                        <span class="font-semibold text-emerald-900">{{ $row['data']['name_bn'] ?? $row['data']['name'] ?? '—' }}</span>
                        <span class="text-sm text-stone-500">
                            @if($row['data']['type'] ?? null) · {{ isset(\App\Models\Madrasah::TYPES[$row['data']['type']]) ? __('ui.types.'.$row['data']['type']) : $row['data']['type'] }} @endif
                            @if($row['data']['phone'] ?? null) · {{ $row['data']['phone'] }} @endif
                        </span>
                        @if($row['errors'] !== [])
                            <span class="mt-1 block text-sm font-semibold text-red-700">{{ __('ui.admin.error_label') }}: {{ implode(' ', $row['errors']) }}</span>
                        @endif
                        @if($row['duplicates'] !== [])
                            <span class="mt-1 block text-sm font-semibold text-amber-800">{{ __('ui.admin.possible_duplicate') }}:
                                @foreach($row['duplicates'] as $d)
                                    {{ $d['madrasah']->displayName() }}{{ ! $loop->last ? ', ' : '' }}
                                @endforeach
                            </span>
                        @endif
                    </span>
                </label>
            </div>
        @endforeach
    </div>

    <div class="mt-4 flex gap-2">
        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">{{ __('ui.admin.import_selected') }}</button>
        <a href="{{ route('admin.import.create') }}" class="rounded-lg bg-stone-200 px-4 py-2 font-bold text-stone-700">{{ __('ui.common.cancel') }}</a>
    </div>
</form>
@endsection
