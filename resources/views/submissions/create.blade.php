@extends('layouts.app')

@section('title', 'নতুন মাদ্রাসা জমা দিন — মাদ্রাসাখোঁজ')
@section('meta_description', 'আপনার মাদ্রাসার তথ্য জমা দিন। অ্যাডমিন যাচাই করে প্রকাশ করবেন।')
@section('canonical', url('/joma'))
@section('og_url', url('/joma'))

@section('content')
<section class="mx-auto max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-100">
    <h1 class="text-2xl font-bold text-emerald-950">নতুন মাদ্রাসা জমা দিন</h1>
    <p class="mt-1 text-sm text-stone-500">তথ্য জমা দিলেই প্রকাশিত হবে না — অ্যাডমিন যাচাই করে প্রকাশ করবেন। শুধু সত্য তথ্য দিন; না জানলে ঘরটি খালি রাখুন।</p>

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
            <label for="name" class="block text-sm font-bold text-stone-700">মাদ্রাসার নাম (ইংরেজি) *</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" placeholder="যেমন: Jamia Islamia Darul Uloom">
        </div>
        <div>
            <label for="name_bn" class="block text-sm font-bold text-stone-700">মাদ্রাসার নাম (বাংলা)</label>
            <input id="name_bn" type="text" name="name_bn" value="{{ old('name_bn') }}" maxlength="255"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" placeholder="যেমন: জামিয়া ইসলামিয়া দারুল উলুম">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="type" class="block text-sm font-bold text-stone-700">ধরন *</label>
                <select id="type" name="type" required class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">বেছে নিন</option>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="district_id" class="block text-sm font-bold text-stone-700">জেলা *</label>
                <select id="district_id" name="district_id" required class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">বেছে নিন</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" @selected((string) old('district_id') === (string) $district->id)>{{ $district->name_bn }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="upazila_id" class="block text-sm font-bold text-stone-700">উপজেলা</label>
            <select id="upazila_id" name="upazila_id" class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                <option value="">বেছে নিন (যদি থাকে)</option>
                @foreach($districts as $district)
                    <optgroup label="{{ $district->name_bn }}">
                        @foreach($upazilas->where('district_id', $district->id) as $upazila)
                            <option value="{{ $upazila->id }}" @selected((string) old('upazila_id') === (string) $upazila->id)>{{ $upazila->name_bn }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div>
            <label for="address" class="block text-sm font-bold text-stone-700">ঠিকানা</label>
            <input id="address" type="text" name="address" value="{{ old('address') }}" maxlength="500"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="block text-sm font-bold text-stone-700">ফোন</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" maxlength="50"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
            <div>
                <label for="email" class="block text-sm font-bold text-stone-700">ইমেইল</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="website" class="block text-sm font-bold text-stone-700">ওয়েবসাইট</label>
                <input id="website" type="url" name="website" value="{{ old('website') }}" maxlength="255"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2" placeholder="https://">
            </div>
            <div>
                <label for="founded_year" class="block text-sm font-bold text-stone-700">প্রতিষ্ঠার সাল</label>
                <input id="founded_year" type="number" name="founded_year" value="{{ old('founded_year') }}" min="1700" max="{{ date('Y') }}"
                       class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="level" class="block text-sm font-bold text-stone-700">সর্বোচ্চ স্তর</label>
                <select id="level" name="level" class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">বেছে নিন</option>
                    @foreach($levels as $key => $label)
                        <option value="{{ $key }}" @selected(old('level') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gender" class="block text-sm font-bold text-stone-700">ছাত্র-ছাত্রী</label>
                <select id="gender" name="gender" class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
                    <option value="">বেছে নিন</option>
                    @foreach($genders as $key => $label)
                        <option value="{{ $key }}" @selected(old('gender') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="muhtamim" class="block text-sm font-bold text-stone-700">মুহতামিম / অধ্যক্ষ</label>
            <input id="muhtamim" type="text" name="muhtamim" value="{{ old('muhtamim') }}" maxlength="255"
                   class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm font-bold text-stone-700">
            <input type="checkbox" name="residential" value="1" @checked(old('residential'))> আবাসিক সুবিধা আছে
        </label>
        <div>
            <label for="description" class="block text-sm font-bold text-stone-700">সংক্ষিপ্ত বিবরণ</label>
            <textarea id="description" name="description" rows="4" maxlength="2000"
                      class="mt-1 w-full rounded-lg border border-stone-300 px-4 py-2">{{ old('description') }}</textarea>
        </div>
        <button type="submit" class="rounded-lg bg-emerald-800 px-6 py-3 font-bold text-white">জমা দিন</button>
    </form>
</section>
@endsection
