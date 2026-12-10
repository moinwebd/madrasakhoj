{{--
    Representative's own account: name (editable) + email
    (read-only). Madrasah information is separate — it lives on
    the edit-profile page.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.account_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.account_heading'))
@section('rep_subtitle', __('ui.rep.account_intro'))

@section('rep_content')
<form action="{{ route('rep.account.update') }}" method="POST" class="card space-y-4 p-4">
    @csrf
    @method('PUT')
    <div>
        <label for="a-name" class="field-label">{{ __('ui.rep.account_name') }} *</label>
        <input id="a-name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="field">
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="a-email" class="field-label">{{ __('ui.rep.account_email') }}</label>
        <input id="a-email" type="email" value="{{ $user->email }}" readonly class="field bg-stone-50 text-stone-500">
        <p class="field-hint">{{ __('ui.rep.account_intro') }}</p>
    </div>
    <button type="submit" class="btn-primary">{{ __('ui.rep.save_changes') }}</button>
</form>

<p class="mt-4 text-sm"><a href="{{ route('rep.account.password') }}" class="link">{{ __('ui.rep.menu_change_password') }}</a></p>
@endsection
