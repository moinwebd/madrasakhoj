<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\User;
use App\Support\AdminLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Link representatives to a madrasah (Phase 2). ADMIN-ONLY, from the
 * admin madrasah detail page. The admin enters a name + email and
 * sets a password; if no account exists for that email, one is
 * created (public registration stays OFF). The link is approved
 * immediately — the admin is the one creating it.
 */
class RepresentativeController extends Controller
{
    public function store(Request $request, Madrasah $madrasah)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $user = User::firstOrCreate(
            ['email' => $validated['email']],
            [
                'name' => $validated['name'],
                'password' => Hash::make($validated['password']),
            ]
        );

        if ($user->is_admin) {
            return back()->with('error', 'অ্যাডমিন অ্যাকাউন্টকে প্রতিনিধি বানানো যাবে না।');
        }

        if (MadrasahRepresentative::where('user_id', $user->id)
            ->where('madrasah_id', $madrasah->id)->exists()) {
            return back()->with('error', 'এই ব্যবহারকারী ইতিমধ্যে এই মাদ্রাসার প্রতিনিধি হিসেবে যুক্ত আছেন।');
        }

        MadrasahRepresentative::create([
            'user_id' => $user->id,
            'madrasah_id' => $madrasah->id,
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AdminLog::record(
            'representative.link',
            $madrasah,
            'প্রতিনিধি যুক্ত করা হয়েছে: '.$user->name.' ('.$user->email.') — '.($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', 'প্রতিনিধি যুক্ত করা হয়েছে — '.$user->name.' এখন /login দিয়ে প্রতিনিধি ড্যাশবোর্ডে ঢুকতে পারবেন।');
    }

    /** Remove a representative link (the user account itself stays). */
    public function destroy(Request $request, Madrasah $madrasah, MadrasahRepresentative $representative)
    {
        if ($representative->madrasah_id !== $madrasah->id) {
            abort(404);
        }

        $name = $representative->user?->name ?? $representative->user?->email ?? '';
        $representative->delete();

        AdminLog::record(
            'representative.unlink',
            $madrasah,
            'প্রতিনিধি সরানো হয়েছে: '.$name.' — '.($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', 'প্রতিনিধি সরানো হয়েছে।');
    }
}
