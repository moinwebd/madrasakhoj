{{--
    Representative's password change: current password must be
    correct first; the new password follows the same strong rule
    as registration. Saving never logs the rep out.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.password_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.password_heading'))
@section('rep_subtitle', __('ui.rep.password_intro'))

@section('rep_content')
<form action="{{ route('rep.account.password.update') }}" method="POST" class="card space-y-4 p-4">
    @csrf
    @method('PUT')
    <div>
        <label for="p-current" class="field-label">{{ __('ui.rep.current_password') }} *</label>
        <div class="relative">
            <input id="p-current" type="password" name="current_password" required autocomplete="current-password" class="field pr-11">
            @include('partials.password-toggle')
        </div>
        @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="p-new" class="field-label">{{ __('ui.rep.new_password') }} *</label>
        <div class="relative">
            <input id="p-new" type="password" name="password" required autocomplete="new-password" class="field pr-11">
            @include('partials.password-toggle')
        </div>
        @error('password')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="p-confirm" class="field-label">{{ __('ui.rep.new_password_confirmation') }} *</label>
        <div class="relative">
            <input id="p-confirm" type="password" name="password_confirmation" required autocomplete="new-password" class="field pr-11">
            @include('partials.password-toggle')
        </div>
    </div>
    <button type="submit" class="btn-primary">{{ __('ui.rep.change_password_btn') }}</button>
</form>
@endsection
