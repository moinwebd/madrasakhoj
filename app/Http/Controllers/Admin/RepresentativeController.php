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
    /** All representative links — who manages which madrasah. */
    public function index(Request $request)
    {
        $representatives = MadrasahRepresentative::with(['user', 'madrasah', 'approvedBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                    ->orWhereHas('madrasah', fn ($m) => $m->where('name_bn', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        return view('admin.representatives.index', [
            'representatives' => $representatives,
            'filters' => $request->only(['status', 'q']),
        ]);
    }

    public function store(Request $request, Madrasah $madrasah)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        // An existing account is LINKED, never overwritten: the
        // entered password is used only when a new account is
        // created. The flash message says so — the admin must know
        // the old password still applies.
        $existingUser = User::where('email', $validated['email'])->first();

        if ($existingUser !== null) {
            $user = $existingUser;
        } else {
            // role is not mass-assignable (see User $fillable) —
            // set it by direct assignment after creating.
            $user = User::create([
                'name' => $validated['name'],
                'password' => Hash::make($validated['password']),
                'email' => $validated['email'],
            ]);
            $user->is_admin = false;
            $user->role = 'representative';
            $user->save();
        }

        if ($user->is_admin) {
            return back()->with('error', __('ui.flash.rep_cannot_be_admin'));
        }

        if (MadrasahRepresentative::where('user_id', $user->id)
            ->where('madrasah_id', $madrasah->id)->exists()) {
            return back()->with('error', __('ui.flash.rep_already_linked'));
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

        $message = __('ui.flash.rep_added', ['name' => $user->name]);
        if ($existingUser !== null) {
            // The account already existed — the password just typed
            // was NOT saved; the account's existing password still
            // applies.
            $message .= ' (এই ইমেইলের অ্যাকাউন্ট আগে থেকেই ছিল — আগের পাসওয়ার্ডই প্রযোজ্য, নতুন পাসওয়ার্ড সেট করা হয়নি।)';
        }

        return back()->with('success', $message);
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

        return back()->with('success', __('ui.flash.rep_removed'));
    }
}
