@extends('layouts.app')

@section('title', __('ui.auth.register_title'))
@section('meta_description', __('ui.auth.register_meta'))
@section('robots', 'noindex, nofollow')

@section('content')
<section class="card mx-auto max-w-2xl p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.auth.register_heading') }}</h1>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.auth.register_note') }}</p>

    @if($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-900 ring-1 ring-red-100">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('rep.register.store') }}" method="POST" class="mt-6 space-y-4">
        @csrf

        <h2 class="text-lg font-semibold text-emerald-950">{{ __('ui.auth.account_section') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="field-label">{{ __('ui.auth.your_name') }} *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255"
                       class="field" autocomplete="name">
            </div>
            <div>
                <label for="email" class="field-label">{{ __('ui.auth.email') }} *</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                       class="field" autocomplete="email">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">{{ __('ui.auth.password') }} *</label>
                <div class="relative">
                    <input id="password" type="password" name="password" required minlength="8"
                           class="field pr-11" autocomplete="new-password">
                    @include('partials.password-toggle')
                </div>
                <p class="mt-1 text-xs text-stone-500">{{ __('ui.auth.password_hint') }}</p>
            </div>
            <div>
                <label for="password_confirmation" class="field-label">{{ __('ui.auth.password_again') }} *</label>
                <div class="relative">
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                           class="field pr-11" autocomplete="new-password">
                    @include('partials.password-toggle')
                </div>
            </div>
        </div>

        <h2 class="pt-2 text-lg font-semibold text-emerald-950">{{ __('ui.auth.madrasah_section') }}</h2>
        <div>
            <label for="madrasah_name" class="field-label">{{ __('ui.submit.name_en') }} *</label>
            <input id="madrasah_name" type="text" name="madrasah_name" value="{{ old('madrasah_name') }}" required maxlength="255"
                   class="field" placeholder="{{ __('ui.submit.name_en_ph') }}">
            <p class="field-hint">{{ __('ui.submit.name_admin_note') }}</p>
        </div>
        <div>
            <label for="madrasah_name_bn" class="field-label">{{ __('ui.submit.name_bn') }}</label>
            <input id="madrasah_name_bn" type="text" name="madrasah_name_bn" value="{{ old('madrasah_name_bn') }}" maxlength="255"
                   class="field" placeholder="{{ __('ui.submit.name_bn_ph') }}">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="type" class="field-label">{{ __('ui.submit.type') }} *</label>
                <select id="type" name="type" required class="field">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(old('type') === $key)>{{ __('ui.types.'.$key) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="district_id" class="field-label">{{ __('ui.submit.district') }} *</label>
                <select id="district_id" name="district_id" required class="field">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected((string) old('district_id') === (string) $district->id)>{{ $district->displayName() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="upazila_id" class="field-label">{{ __('ui.submit.upazila') }}</label>
            <select id="upazila_id" name="upazila_id" class="field" data-cascade-parent="district_id">
                <option value="">{{ __('ui.submit.upazila_choose') }}</option>
                @foreach($upazilas as $upazila)
                    <option value="{{ $upazila->id }}" data-parent="{{ $upazila->district_id }}" @selected((string) old('upazila_id') === (string) $upazila->id)>{{ $upazila->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="union_id" class="field-label">{{ __('ui.submit.union') }}</label>
                <select id="union_id" name="union_id" class="field" data-cascade-parent="upazila_id" data-cascade-url="{{ route('locations.unions') }}?upazila_id=" data-empty-text="{{ __('ui.submit.no_unions') }}" @if(old('union_id')) data-selected="{{ old('union_id') }}" @endif>
                    <option value="">{{ old('upazila_id') ? __('ui.submit.union_choose') : __('ui.submit.union_pick_upazila') }}</option>
                    @if(old('union_id') && ($oldUnion = \App\Models\Union::find(old('union_id'))))
                        <option value="{{ $oldUnion->id }}" selected>{{ $oldUnion->displayName() }}</option>
                    @endif
                </select>
            </div>
            <div>
                <label for="village_id" class="field-label">{{ __('ui.submit.village') }}</label>
                <select id="village_id" name="village_id" class="field" data-cascade-parent="union_id" data-cascade-url="{{ route('locations.villages') }}?union_id=" data-empty-text="{{ __('ui.submit.no_villages') }}" @if(old('village_id')) data-selected="{{ old('village_id') }}" @endif>
                    <option value="">{{ old('union_id') ? __('ui.submit.village_choose') : __('ui.submit.village_pick_union') }}</option>
                    @if(old('village_id') && ($oldVillage = \App\Models\Village::find(old('village_id'))))
                        <option value="{{ $oldVillage->id }}" selected>{{ $oldVillage->displayName() }}</option>
                    @endif
                </select>
            </div>
        </div>
        <div>
            <label for="address" class="field-label">{{ __('ui.submit.address') }}</label>
            <input id="address" type="text" name="address" value="{{ old('address') }}" maxlength="500" class="field">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="field-label">{{ __('ui.submit.phone') }}</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" maxlength="50" class="field">
            </div>
            <div>
                <label for="madrasah_email" class="field-label">{{ __('ui.submit.email') }}</label>
                <input id="madrasah_email" type="email" name="madrasah_email" value="{{ old('madrasah_email') }}" maxlength="255" class="field">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="website" class="field-label">{{ __('ui.submit.website') }}</label>
                <input id="website" type="url" name="website" value="{{ old('website') }}" maxlength="255" class="field" placeholder="https://">
            </div>
            <div>
                <label for="founded_year" class="field-label">{{ __('ui.submit.founded_year') }}</label>
                <input id="founded_year" type="number" name="founded_year" value="{{ old('founded_year') }}" min="1700" max="{{ date('Y') }}" class="field">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="level" class="field-label">{{ __('ui.submit.level') }}</label>
                <select id="level" name="level" class="field">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($levels as $key => $label)
                        <option value="{{ $key }}" @selected(old('level') === $key)>{{ __('ui.levels.'.$key) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gender" class="field-label">{{ __('ui.submit.gender') }}</label>
                <select id="gender" name="gender" class="field">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($genders as $key => $label)
                        <option value="{{ $key }}" @selected(old('gender') === $key)>{{ __('ui.genders.'.$key) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="board" class="field-label">{{ __('ui.fields.board') }}</label>
            <select id="board" name="board" class="field">
                <option value="">{{ __('ui.common.choose') }}</option>
                @foreach($boards as $board)
                    <option value="{{ $board }}" @selected(old('board') === $board)>{{ $board }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="muhtamim" class="field-label">{{ __('ui.submit.muhtamim') }}</label>
            <input id="muhtamim" type="text" name="muhtamim" value="{{ old('muhtamim') }}" maxlength="255" class="field">
        </div>
        <div>
            <label for="description" class="field-label">{{ __('ui.submit.description') }}</label>
            <textarea id="description" name="description" rows="3" maxlength="2000" class="field">{{ old('description') }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="residential" value="1" @checked(old('residential'))> {{ __('ui.submit.residential') }}
        </label>

        <button type="submit" class="w-full rounded-lg bg-emerald-800 px-6 py-3 font-semibold text-white">{{ __('ui.auth.register_btn') }}</button>
        <p class="text-center text-sm text-stone-500">{{ __('ui.auth.have_account') }} <a href="{{ route('login') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.auth.login_btn') }}</a></p>
    </form>
</section>
@endsection
