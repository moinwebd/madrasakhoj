@extends('layouts.app')

@section('title', __('ui.submit.title'))
@section('meta_description', __('ui.submit.meta'))
@section('canonical', url('/joma'))
@section('og_url', url('/joma'))

@section('content')
<section class="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-100">
    <h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.submit.heading') }}</h1>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.submit.intro') }}</p>

    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-900">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('submissions.store') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="name" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.name_en') }} *</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" placeholder="{{ __('ui.submit.name_en_ph') }}">
        </div>
        <div>
            <label for="name_bn" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.name_bn') }}</label>
            <input id="name_bn" type="text" name="name_bn" value="{{ old('name_bn') }}" maxlength="255"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" placeholder="{{ __('ui.submit.name_bn_ph') }}">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="type" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.type') }} *</label>
                <select id="type" name="type" required class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(old('type') === $key)>{{ __('ui.types.'.$key) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="district_id" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.district') }} *</label>
                <select id="district_id" name="district_id" required class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected((string) old('district_id') === (string) $district->id)>{{ $district->displayName() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="upazila_id" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.upazila') }}</label>
            <select id="upazila_id" name="upazila_id" class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                <option value="">{{ __('ui.submit.upazila_choose') }}</option>
                @foreach($districts as $district)
                    <optgroup label="{{ $district->displayName() }}">
                        @foreach($upazilas->where('district_id', $district->id) as $upazila)
                            <option value="{{ $upazila->id }}" @selected((string) old('upazila_id') === (string) $upazila->id)>{{ $upazila->displayName() }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div>
            <label for="address" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.address') }}</label>
            <input id="address" type="text" name="address" value="{{ old('address') }}" maxlength="500"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.phone') }}</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" maxlength="50"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
            <div>
                <label for="email" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="website" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.website') }}</label>
                <input id="website" type="url" name="website" value="{{ old('website') }}" maxlength="255"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" placeholder="https://">
            </div>
            <div>
                <label for="founded_year" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.founded_year') }}</label>
                <input id="founded_year" type="number" name="founded_year" value="{{ old('founded_year') }}" min="1700" max="{{ date('Y') }}"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="level" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.level') }}</label>
                <select id="level" name="level" class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($levels as $key => $label)
                        <option value="{{ $key }}" @selected(old('level') === $key)>{{ __('ui.levels.'.$key) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gender" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.gender') }}</label>
                <select id="gender" name="gender" class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">{{ __('ui.common.choose') }}</option>
                    @foreach($genders as $key => $label)
                        <option value="{{ $key }}" @selected(old('gender') === $key)>{{ __('ui.genders.'.$key) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="muhtamim" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.muhtamim') }}</label>
            <input id="muhtamim" type="text" name="muhtamim" value="{{ old('muhtamim') }}" maxlength="255"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm font-bold text-stone-700">
            <input type="checkbox" name="residential" value="1" @checked(old('residential'))> {{ __('ui.submit.residential') }}
        </label>
        <div>
            <label for="description" class="block text-sm font-bold text-stone-700">{{ __('ui.submit.description') }}</label>
            <textarea id="description" name="description" rows="4" maxlength="2000"
                      class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">{{ old('description') }}</textarea>
        </div>
        <button type="submit" class="rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">{{ __('ui.submit.submit_btn') }}</button>
    </form>
</section>
@endsection
