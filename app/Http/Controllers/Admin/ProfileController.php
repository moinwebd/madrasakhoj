<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Admin profile & account settings (User Management → Admin Profile,
 * Settings → Account Settings — the same page, one route).
 *
 * The admin can edit their name, change their email (unique except
 * self) and change their password (current password must be correct
 * first). Saving never logs the admin out — the session stays alive.
 */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.profile.edit', ['admin' => $request->user()]);
    }

    public function update(Request $request)
    {
        $admin = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$admin->id],
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'current_password' => ['required_with:password', 'string', 'current_password'],
        ]);

        $admin->name = $validated['name'];
        $admin->email = $validated['email'];

        if (! empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        $admin->save();

        return redirect()->route('admin.profile.edit')
            ->with('success', __('ui.flash.profile_saved'));
    }
}
