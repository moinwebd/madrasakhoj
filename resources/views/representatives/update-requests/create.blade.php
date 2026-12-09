@extends('layouts.app')

@section('title', __('ui.rep.update_request_heading'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.rep.update_request_heading') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.rep.update_request_intro', ['name' => $madrasah->displayName()]) }}</p>
<p class="mt-2"><a href="{{ route('rep.dashboard', ['madrasah' => $madrasah->id]) }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

<form action="{{ route('rep.update-requests.store', $madrasah) }}" method="POST" class="mt-6 space-y-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    @csrf

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="f-phone" class="text-sm font-bold">{{ $labels['phone'] }}</label>
            <input id="f-phone" type="text" name="phone" value="{{ old('phone', $madrasah->phone) }}" maxlength="50" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-email" class="text-sm font-bold">{{ $labels['email'] }}</label>
            <input id="f-email" type="email" name="email" value="{{ old('email', $madrasah->email) }}" maxlength="255" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-website" class="text-sm font-bold">{{ $labels['website'] }}</label>
            <input id="f-website" type="url" name="website" value="{{ old('website', $madrasah->website) }}" maxlength="255" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('website')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-founded" class="text-sm font-bold">{{ $labels['founded_year'] }}</label>
            <input id="f-founded" type="number" name="founded_year" value="{{ old('founded_year', $madrasah->founded_year) }}" min="1700" max="{{ date('Y') }}" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('founded_year')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-muhtamim" class="text-sm font-bold">{{ $labels['muhtamim'] }}</label>
            <input id="f-muhtamim" type="text" name="muhtamim" value="{{ old('muhtamim', $madrasah->muhtamim) }}" maxlength="255" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('muhtamim')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-teachers" class="text-sm font-bold">{{ $labels['teachers_count'] }}</label>
            <input id="f-teachers" type="number" name="teachers_count" value="{{ old('teachers_count', $madrasah->teachers_count) }}" min="0" max="1000000" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('teachers_count')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-students" class="text-sm font-bold">{{ $labels['students_count'] }}</label>
            <input id="f-students" type="number" name="students_count" value="{{ old('students_count', $madrasah->students_count) }}" min="0" max="1000000" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('students_count')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-gender" class="text-sm font-bold">{{ $labels['gender'] }}</label>
            <select id="f-gender" name="gender" class="mt-1 w-full rounded-lg border px-3 py-2">
                <option value="">{{ __('ui.common.unknown_option') }}</option>
                @foreach($genders as $key => $label)
                    <option value="{{ $key }}" @selected(old('gender', $madrasah->gender) === $key)>{{ __('ui.genders.'.$key) }}</option>
                @endforeach
            </select>
            @error('gender')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-level" class="text-sm font-bold">{{ $labels['level'] }}</label>
            <select id="f-level" name="level" class="mt-1 w-full rounded-lg border px-3 py-2">
                <option value="">{{ __('ui.common.unknown_option') }}</option>
                @foreach($levels as $key => $label)
                    <option value="{{ $key }}" @selected(old('level', $madrasah->level) === $key)>{{ __('ui.levels.'.$key) }}</option>
                @endforeach
            </select>
            @error('level')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex items-end gap-4">
            <label class="flex items-center gap-2 text-sm font-bold">
                <input type="hidden" name="admission_open" value="0">
                <input type="checkbox" name="admission_open" value="1" @checked((bool) old('admission_open', $madrasah->admission_open)) class="h-4 w-4"> {{ __('ui.rep.admission_running') }}
            </label>
            <label class="flex items-center gap-2 text-sm font-bold">
                <input type="hidden" name="residential" value="0">
                <input type="checkbox" name="residential" value="1" @checked((bool) old('residential', $madrasah->residential)) class="h-4 w-4"> {{ __('ui.rep.residential') }}
            </label>
        </div>
    </div>

    <div>
        <label for="f-address" class="text-sm font-bold">{{ $labels['address'] }}</label>
        <textarea id="f-address" name="address" rows="2" maxlength="1000" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('address', $madrasah->address) }}</textarea>
        @error('address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="f-description" class="text-sm font-bold">{{ $labels['description'] }}</label>
        <textarea id="f-description" name="description" rows="3" maxlength="5000" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('description', $madrasah->description) }}</textarea>
        @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="f-admission-info" class="text-sm font-bold">{{ $labels['admission_info'] }}</label>
        <textarea id="f-admission-info" name="admission_info" rows="3" maxlength="5000" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('admission_info', $madrasah->admission_info) }}</textarea>
        @error('admission_info')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="f-departments" class="text-sm font-bold">{{ $labels['departments'] }}</label>
        <textarea id="f-departments" name="departments" rows="2" maxlength="5000" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('departments', $madrasah->departments) }}</textarea>
        @error('departments')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="f-facilities" class="text-sm font-bold">{{ $labels['facilities'] }}</label>
        <textarea id="f-facilities" name="facilities" rows="2" maxlength="5000" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('facilities', $madrasah->facilities) }}</textarea>
        @error('facilities')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="f-boards" class="text-sm font-bold">{{ $labels['boards'] }}</label>
        <textarea id="f-boards" name="boards" rows="2" maxlength="5000" class="mt-1 w-full rounded-lg border px-3 py-2">{{ old('boards', $madrasah->boards) }}</textarea>
        @error('boards')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="f-latitude" class="text-sm font-bold">{{ $labels['latitude'] }}</label>
            <input id="f-latitude" type="number" name="latitude" value="{{ old('latitude', $madrasah->latitude) }}" step="0.0000001" min="-90" max="90" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('latitude')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="f-longitude" class="text-sm font-bold">{{ $labels['longitude'] }}</label>
            <input id="f-longitude" type="number" name="longitude" value="{{ old('longitude', $madrasah->longitude) }}" step="0.0000001" min="-180" max="180" class="mt-1 w-full rounded-lg border px-3 py-2">
            @error('longitude')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="text-xs text-stone-500">{{ __('ui.admin.coordinates_intro') }}</p>

    <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2 font-bold text-white">{{ __('ui.rep.submit_request') }}</button>
</form>

@if($pending->isNotEmpty())
    <section class="mt-8">
        <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.rep.pending_list') }}</h2>
        <ul class="mt-2 space-y-2">
            @foreach($pending as $r)
                <li class="rounded-lg bg-white px-4 py-2 text-sm shadow-sm ring-1 ring-stone-100">
                    {{ $r->created_at->format('d/m/Y H:i') }} —
                    {{ collect(array_keys($r->changes ?? []))->map(fn ($f) => $labels[$f] ?? $f)->implode(', ') }}
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
