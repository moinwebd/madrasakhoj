{{--
    Madrasah profile edit (update request). Same fields and rules as
    before, now grouped so the form is not one enormous block. The
    request still goes to the admin — the live profile changes only
    after approval. Name, type, district and EIIN cannot be changed
    here (see the intro text).
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.update_request_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.update_request_heading'))
@section('rep_subtitle', __('ui.rep.update_request_intro', ['name' => $madrasah->displayName()]))

@section('rep_content')
<p class="mb-4"><a href="{{ route('rep.madrasah.show', $madrasah) }}" class="link">← {{ __('ui.rep.menu_info') }}</a></p>

<form action="{{ route('rep.update-requests.store', $madrasah) }}" method="POST" class="space-y-4">
    @csrf

    {{-- Basic information --}}
    <fieldset class="card-flat p-4 sm:p-5">
        <legend class="group-title">{{ __('ui.rep.group_basic') }}</legend>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="f-founded" class="field-label">{{ $labels['founded_year'] }}</label>
                <input id="f-founded" type="number" name="founded_year" value="{{ old('founded_year', $madrasah->founded_year) }}" min="1700" max="{{ date('Y') }}" class="field">
                @error('founded_year')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-muhtamim" class="field-label">{{ $labels['muhtamim'] }}</label>
                <input id="f-muhtamim" type="text" name="muhtamim" value="{{ old('muhtamim', $madrasah->muhtamim) }}" maxlength="255" class="field">
                @error('muhtamim')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-teachers" class="field-label">{{ $labels['teachers_count'] }}</label>
                <input id="f-teachers" type="number" name="teachers_count" value="{{ old('teachers_count', $madrasah->teachers_count) }}" min="0" max="1000000" class="field">
                @error('teachers_count')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-students" class="field-label">{{ $labels['students_count'] }}</label>
                <input id="f-students" type="number" name="students_count" value="{{ old('students_count', $madrasah->students_count) }}" min="0" max="1000000" class="field">
                @error('students_count')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-gender" class="field-label">{{ $labels['gender'] }}</label>
                <select id="f-gender" name="gender" class="field">
                    <option value="">{{ __('ui.common.unknown_option') }}</option>
                    @foreach($genders as $key => $label)
                        <option value="{{ $key }}" @selected(old('gender', $madrasah->gender) === $key)>{{ __('ui.genders.'.$key) }}</option>
                    @endforeach
                </select>
                @error('gender')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-level" class="field-label">{{ $labels['level'] }}</label>
                <select id="f-level" name="level" class="field">
                    <option value="">{{ __('ui.common.unknown_option') }}</option>
                    @foreach($levels as $key => $label)
                        <option value="{{ $key }}" @selected(old('level', $madrasah->level) === $key)>{{ __('ui.levels.'.$key) }}</option>
                    @endforeach
                </select>
                @error('level')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap items-end gap-4">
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
    </fieldset>

    {{-- Address & location --}}
    <fieldset class="card-flat p-4 sm:p-5">
        <legend class="group-title">{{ __('ui.rep.group_address') }}</legend>
        <div class="mt-3 space-y-4">
            <div>
                <label for="f-address" class="field-label">{{ $labels['address'] }}</label>
                <textarea id="f-address" name="address" rows="2" maxlength="1000" class="field">{{ old('address', $madrasah->address) }}</textarea>
                @error('address')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-latitude" class="field-label">{{ $labels['latitude'] }}</label>
                    <input id="f-latitude" type="number" name="latitude" value="{{ old('latitude', $madrasah->latitude) }}" step="0.0000001" min="-90" max="90" class="field">
                    @error('latitude')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="f-longitude" class="field-label">{{ $labels['longitude'] }}</label>
                    <input id="f-longitude" type="number" name="longitude" value="{{ old('longitude', $madrasah->longitude) }}" step="0.0000001" min="-180" max="180" class="field">
                    @error('longitude')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="text-xs text-stone-500">{{ __('ui.admin.coordinates_intro') }}</p>
        </div>
    </fieldset>

    {{-- Contact information --}}
    <fieldset class="card-flat p-4 sm:p-5">
        <legend class="group-title">{{ __('ui.rep.group_contact') }}</legend>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="f-phone" class="field-label">{{ $labels['phone'] }}</label>
                <input id="f-phone" type="text" name="phone" value="{{ old('phone', $madrasah->phone) }}" maxlength="50" class="field">
                @error('phone')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-email" class="field-label">{{ $labels['email'] }}</label>
                <input id="f-email" type="email" name="email" value="{{ old('email', $madrasah->email) }}" maxlength="255" class="field">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="f-website" class="field-label">{{ $labels['website'] }}</label>
                <input id="f-website" type="url" name="website" value="{{ old('website', $madrasah->website) }}" maxlength="255" class="field">
                @error('website')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </fieldset>

    {{-- Education & facilities --}}
    <fieldset class="card-flat p-4 sm:p-5">
        <legend class="group-title">{{ __('ui.rep.group_education') }}</legend>
        <div class="mt-3 space-y-4">
            <div>
                <label for="f-departments" class="field-label">{{ $labels['departments'] }}</label>
                <textarea id="f-departments" name="departments" rows="2" maxlength="5000" class="field">{{ old('departments', $madrasah->departments) }}</textarea>
                @error('departments')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-facilities" class="field-label">{{ $labels['facilities'] }}</label>
                <textarea id="f-facilities" name="facilities" rows="2" maxlength="5000" class="field">{{ old('facilities', $madrasah->facilities) }}</textarea>
                @error('facilities')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-boards" class="field-label">{{ $labels['boards'] }}</label>
                <textarea id="f-boards" name="boards" rows="2" maxlength="5000" class="field">{{ old('boards', $madrasah->boards) }}</textarea>
                @error('boards')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </fieldset>

    {{-- Additional information --}}
    <fieldset class="card-flat p-4 sm:p-5">
        <legend class="group-title">{{ __('ui.rep.group_extra') }}</legend>
        <div class="mt-3 space-y-4">
            <div>
                <label for="f-description" class="field-label">{{ $labels['description'] }}</label>
                <textarea id="f-description" name="description" rows="3" maxlength="5000" class="field">{{ old('description', $madrasah->description) }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="f-admission-info" class="field-label">{{ $labels['admission_info'] }}</label>
                <textarea id="f-admission-info" name="admission_info" rows="3" maxlength="5000" class="field">{{ old('admission_info', $madrasah->admission_info) }}</textarea>
                @error('admission_info')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </fieldset>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <button type="submit" class="btn-primary w-full sm:w-auto">{{ __('ui.rep.submit_request') }}</button>
        <a href="{{ route('rep.madrasah.show', $madrasah) }}" class="link text-center sm:text-left">{{ __('ui.common.cancel') }}</a>
    </div>
</form>

@if($pending->isNotEmpty())
    <section class="mt-6">
        <h2 class="group-title">{{ __('ui.rep.pending_list') }}</h2>
        <ul class="mt-2 space-y-2">
            @foreach($pending as $r)
                <li class="card-flat px-4 py-2 text-sm">
                    {{ $r->created_at->format('d/m/Y H:i') }} —
                    {{ collect(array_keys($r->changes ?? []))->map(fn ($f) => $labels[$f] ?? $f)->implode(', ') }}
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
