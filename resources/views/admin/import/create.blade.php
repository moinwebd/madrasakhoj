@extends('layouts.app')

@section('title', __('ui.admin.import_title') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.import_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.import_intro') }}</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="font-bold text-emerald-950">{{ __('ui.admin.csv_columns') }}</h2>
    <p class="mt-1 text-sm text-stone-600">{{ __('ui.admin.csv_required') }} <strong>name</strong> (বা বাংলা নাম), <strong>type</strong> (alia / qawmi / nurani / hifz / kindergarten / ebtedayee), <strong>district</strong> (জেলার slug বা বাংলা নাম)।</p>
    <p class="mt-1 text-sm text-stone-600">{{ __('ui.admin.csv_optional') }} name_bn, upazila, address, phone, email, website, founded_year, muhtamim, teachers_count, students_count, gender, level, residential, admission_open, eiin, description, departments, facilities, boards।</p>
    <p class="mt-1 text-sm text-stone-600">{{ __('ui.admin.csv_limits') }}</p>

    <form action="{{ route('admin.import.preview') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3">
        @csrf
        <div>
            <label for="csv" class="block text-sm font-bold text-stone-700">{{ __('ui.admin.csv_file') }}</label>
            <input type="file" id="csv" name="csv" accept=".csv,text/csv" required class="mt-1 block w-full rounded-lg border border-stone-300 px-3 py-2">
            @error('csv')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">{{ __('ui.admin.preview_btn') }}</button>
    </form>
</section>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="font-bold text-emerald-950">{{ __('ui.admin.export_heading') }}</h2>
    <p class="mt-1 text-sm text-stone-600">{{ __('ui.admin.export_intro') }}</p>
    <p class="mt-2"><a href="{{ route('admin.export') }}" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">{{ __('ui.admin.export_btn') }}</a></p>
</section>
@endsection
