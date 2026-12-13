@extends('layouts.admin')

@section('title', __('ui.admin.edit_title', ['name' => $madrasah->displayName()]) . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.edit_title', ['name' => $madrasah->displayName()]))
@section('content')
<div>
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.edit_title', ['name' => $madrasah->displayName()]) }}</h1>
    <p class="page-sub">{{ __('ui.admin.edit_intro') }}</p>
</div>

@if($errors->any())
    <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.madrasahs.update', $madrasah) }}" method="POST" class="card mt-6 max-w-2xl space-y-4 p-6">
    @csrf
    @method('PUT')

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="field-label">{{ __('ui.submit.name_en') }} *</label>
            <input id="name" type="text" name="name" value="{{ old('name', $madrasah->name) }}" required maxlength="255" class="field">
        </div>
        <div>
            <label for="name_bn" class="field-label">{{ __('ui.submit.name_bn') }}</label>
            <input id="name_bn" type="text" name="name_bn" value="{{ old('name_bn', $madrasah->name_bn) }}" maxlength="255" class="field">
        </div>
    </div>
    <div>
        <label for="slug" class="field-label">{{ __('ui.admin.edit_slug') }} *</label>
        <input id="slug" type="text" name="slug" value="{{ old('slug', $madrasah->slug) }}" required maxlength="255" class="field">
        <p class="mt-1 text-xs text-stone-500">{{ __('ui.admin.edit_slug_note') }}</p>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="type" class="field-label">{{ __('ui.submit.type') }} *</label>
            <select id="type" name="type" required class="field">
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected(old('type', $madrasah->type) === $key)>{{ __('ui.types.'.$key) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="eiin" class="field-label">{{ __('ui.admin.edit_eiin') }}</label>
            <input id="eiin" type="text" name="eiin" value="{{ old('eiin', $madrasah->eiin) }}" maxlength="20" class="field">
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="elhaqi_number" class="field-label">{{ __('ui.fields.elhaqi_number') }}</label>
            <input id="elhaqi_number" type="text" name="elhaqi_number" value="{{ old('elhaqi_number', $madrasah->elhaqi_number) }}" maxlength="20" class="field">
        </div>
        <div>
            <label for="board" class="field-label">{{ __('ui.fields.board') }}</label>
            <input id="board" type="text" name="board" value="{{ old('board', $madrasah->board) }}" maxlength="100" class="field">
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="district_id" class="field-label">{{ __('ui.submit.district') }} *</label>
            <select id="district_id" name="district_id" required class="field">
                @foreach($districts as $district)
                    <option value="{{ $district->id }}" @selected((string) old('district_id', $madrasah->district_id) === (string) $district->id)>{{ $district->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="upazila_id" class="field-label">{{ __('ui.submit.upazila') }}</label>
            <select id="upazila_id" name="upazila_id" class="field" data-cascade-parent="district_id">
                <option value="">{{ __('ui.submit.upazila_choose') }}</option>
                @foreach($upazilas as $upazila)
                    <option value="{{ $upazila->id }}" data-parent="{{ $upazila->district_id }}" @selected((string) old('upazila_id', $madrasah->upazila_id) === (string) $upazila->id)>{{ $upazila->displayName() }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="union_id" class="field-label">{{ __('ui.submit.union') }}</label>
            <select id="union_id" name="union_id" class="field" data-cascade-parent="upazila_id" data-cascade-url="{{ route('locations.unions') }}?upazila_id=" data-empty-text="{{ __('ui.submit.no_unions') }}" @if(old('union_id', $madrasah->union_id)) data-selected="{{ old('union_id', $madrasah->union_id) }}" @endif>
                <option value="">{{ old('upazila_id', $madrasah->upazila_id) ? __('ui.submit.union_choose') : __('ui.submit.union_pick_upazila') }}</option>
                @if($madrasah->union)
                    <option value="{{ $madrasah->union->id }}" @selected((string) old('union_id', $madrasah->union_id) === (string) $madrasah->union->id)>{{ $madrasah->union->displayName() }}</option>
                @endif
            </select>
        </div>
        <div>
            <label for="village_id" class="field-label">{{ __('ui.submit.village') }}</label>
            <select id="village_id" name="village_id" class="field" data-cascade-parent="union_id" data-cascade-url="{{ route('locations.villages') }}?union_id=" data-empty-text="{{ __('ui.submit.no_villages') }}" @if(old('village_id', $madrasah->village_id)) data-selected="{{ old('village_id', $madrasah->village_id) }}" @endif>
                <option value="">{{ old('union_id', $madrasah->union_id) ? __('ui.submit.village_choose') : __('ui.submit.village_pick_union') }}</option>
                @if($madrasah->village)
                    <option value="{{ $madrasah->village->id }}" @selected((string) old('village_id', $madrasah->village_id) === (string) $madrasah->village->id)>{{ $madrasah->village->displayName() }}</option>
                @endif
            </select>
        </div>
    </div>
    <div>
        <label for="address" class="field-label">{{ __('ui.submit.address') }}</label>
        <input id="address" type="text" name="address" value="{{ old('address', $madrasah->address) }}" maxlength="500" class="field">
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="phone" class="field-label">{{ __('ui.submit.phone') }}</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone', $madrasah->phone) }}" maxlength="50" class="field">
        </div>
        <div>
            <label for="email" class="field-label">{{ __('ui.submit.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $madrasah->email) }}" maxlength="255" class="field">
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="website" class="field-label">{{ __('ui.submit.website') }}</label>
            <input id="website" type="url" name="website" value="{{ old('website', $madrasah->website) }}" maxlength="255" class="field" placeholder="https://">
        </div>
        <div>
            <label for="founded_year" class="field-label">{{ __('ui.submit.founded_year') }}</label>
            <input id="founded_year" type="number" name="founded_year" value="{{ old('founded_year', $madrasah->founded_year) }}" min="1700" max="{{ date('Y') }}" class="field">
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="level" class="field-label">{{ __('ui.submit.level') }}</label>
            <select id="level" name="level" class="field">
                <option value="">{{ __('ui.common.choose') }}</option>
                @foreach($levels as $key => $label)
                    <option value="{{ $key }}" @selected(old('level', $madrasah->level) === $key)>{{ __('ui.levels.'.$key) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="gender" class="field-label">{{ __('ui.submit.gender') }}</label>
            <select id="gender" name="gender" class="field">
                <option value="">{{ __('ui.common.choose') }}</option>
                @foreach($genders as $key => $label)
                    <option value="{{ $key }}" @selected(old('gender', $madrasah->gender) === $key)>{{ __('ui.genders.'.$key) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="muhtamim" class="field-label">{{ __('ui.submit.muhtamim') }}</label>
            <input id="muhtamim" type="text" name="muhtamim" value="{{ old('muhtamim', $madrasah->muhtamim) }}" maxlength="255" class="field">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="teachers_count" class="field-label">{{ __('ui.admin.edit_teachers') }}</label>
                <input id="teachers_count" type="number" name="teachers_count" value="{{ old('teachers_count', $madrasah->teachers_count) }}" min="0" class="field">
            </div>
            <div>
                <label for="students_count" class="field-label">{{ __('ui.admin.edit_students') }}</label>
                <input id="students_count" type="number" name="students_count" value="{{ old('students_count', $madrasah->students_count) }}" min="0" class="field">
            </div>
        </div>
    </div>
    <div>
        <label for="description" class="field-label">{{ __('ui.submit.description') }}</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" class="field">{{ old('description', $madrasah->description) }}</textarea>
    </div>
    <div>
        <label for="departments" class="field-label">{{ __('ui.admin.edit_departments') }}</label>
        <textarea id="departments" name="departments" rows="2" maxlength="2000" class="field">{{ old('departments', $madrasah->departments) }}</textarea>
    </div>
    <div>
        <label for="facilities" class="field-label">{{ __('ui.admin.edit_facilities') }}</label>
        <textarea id="facilities" name="facilities" rows="2" maxlength="2000" class="field">{{ old('facilities', $madrasah->facilities) }}</textarea>
    </div>
    <div>
        <label for="boards" class="field-label">{{ __('ui.admin.edit_boards') }}</label>
        <input id="boards" type="text" name="boards" value="{{ old('boards', $madrasah->boards) }}" maxlength="1000" class="field">
    </div>
    <div>
        <label for="admission_info" class="field-label">{{ __('ui.admin.edit_admission_info') }}</label>
        <textarea id="admission_info" name="admission_info" rows="2" maxlength="2000" class="field">{{ old('admission_info', $madrasah->admission_info) }}</textarea>
    </div>
    <div class="flex flex-wrap gap-4">
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="residential" value="1" @checked(old('residential', $madrasah->residential))> {{ __('ui.submit.residential') }}
        </label>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="admission_open" value="1" @checked(old('admission_open', $madrasah->admission_open))> {{ __('ui.admin.edit_admission_open') }}
        </label>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="verified" value="1" @checked(old('verified', $madrasah->verified))> {{ __('ui.common.verified') }}
        </label>
    </div>

    <div class="flex gap-2">
        <button type="submit" class="btn-primary">{{ __('ui.common.save') }}</button>
        <a href="{{ route('admin.madrasahs.show', $madrasah) }}" class="btn-outline">{{ __('ui.common.cancel') }}</a>
    </div>
</form>
@endsection
