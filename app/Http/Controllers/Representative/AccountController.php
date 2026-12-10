<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Representative's own account (dashboard redesign): name + email
 * view, name edit, and password change. This is the REP's account
 * only — madrasah information lives on the edit-profile page, and
 * the admin profile is a separate page entirely. Changing the
 * password never logs the rep out.
 */
class AccountController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    /** Account page: name (editable) + email (read-only). */
    public function edit(Request $request)
    {
        return view('representatives.account.edit', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $this->myMadrasahs($request)->first(),
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update(['name' => $validated['name']]);

        return redirect()->route('rep.account.edit')
            ->with('success', __('ui.flash.profile_saved'));
    }

    /** Password change form. */
    public function password(Request $request)
    {
        return view('representatives.account.password', [
            'madrasahs' => $this->myMadrasahs($request),
            'madrasah' => $this->myMadrasahs($request)->first(),
            'user' => $request->user(),
        ]);
    }

    public function passwordUpdate(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            // Same strong rule as registration and the admin profile.
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return redirect()->route('rep.account.edit')
            ->with('success', __('ui.flash.password_updated'));
    }
}
