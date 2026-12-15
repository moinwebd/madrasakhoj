<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Madrasah;
use App\Models\Submission;
use App\Models\Upazila;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Public madrasah registration (/nibondhon).
 *
 * A representative creates an account AND submits their madrasah in
 * one form. Nothing is published from here: the account is a plain
 * representative account and the madrasah is saved as a PENDING
 * submission. Only an admin can approve it (see SubmissionReview) —
 * approval creates the madrasah and links the account as its
 * representative. Until then the rep sees only the "awaiting
 * approval" page at /protinidhi/apekkha.
 */
class RepRegistrationController extends Controller
{
    public function create()
    {
        return view('auth.register', [
            'types' => Madrasah::TYPES,
            'genders' => Madrasah::GENDERS,
            'levels' => Madrasah::LEVELS,
            'boards' => Madrasah::BOARDS,
            'districts' => District::orderBy('name_bn')->get(),
            'upazilas' => Upazila::with('district')->orderBy('name_bn')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Account.
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            // Madrasah.
            'madrasah_name' => ['required', 'string', 'max:255'],
            'madrasah_name_bn' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:' . implode(',', array_keys(Madrasah::TYPES))],
            'district_id' => ['required', 'exists:districts,id'],
            'upazila_id' => ['nullable', Rule::exists('upazilas', 'id')->where('district_id', $request->input('district_id'))],
            'union_id' => ['nullable', Rule::exists('unions', 'id')->where('upazila_id', $request->input('upazila_id'))],
            'village_id' => ['nullable', Rule::exists('villages', 'id')->where('union_id', $request->input('union_id'))],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'madrasah_email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'founded_year' => ['nullable', 'integer', 'min:1700', 'max:' . date('Y')],
            'level' => ['nullable', 'in:' . implode(',', array_keys(Madrasah::LEVELS))],
            'gender' => ['nullable', 'in:' . implode(',', array_keys(Madrasah::GENDERS))],
            'muhtamim' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'board' => ['nullable', Rule::in(Madrasah::BOARDS)],
        ]);

        // Account + submission are one unit: if the submission
        // fails, the orphan account must not be left behind.
        [$user, $submission] = DB::transaction(function () use ($validated, $request) {
            // is_admin / role are not mass-assignable (see User
            // $fillable) — set them by direct assignment.
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $user->is_admin = false;
            $user->role = 'representative';
            $user->save();

            // Nullable fields are only present in $validated when the
            // form actually sent them — default them to null, or a form
            // without the optional fields would 500 here.
            $submission = Submission::create([
                'kind' => 'new_madrasah',
                'status' => 'pending',
                'user_id' => $user->id,
                'name' => $validated['madrasah_name'],
                'name_bn' => $validated['madrasah_name_bn'] ?? null,
                'type' => $validated['type'],
                'district_id' => $validated['district_id'],
                'upazila_id' => $validated['upazila_id'] ?? null,
                'union_id' => $validated['union_id'] ?? null,
                'village_id' => $validated['village_id'] ?? null,
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['madrasah_email'] ?? null,
                'website' => $validated['website'] ?? null,
                'founded_year' => $validated['founded_year'] ?? null,
                'level' => $validated['level'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'muhtamim' => $validated['muhtamim'] ?? null,
                'description' => $validated['description'] ?? null,
                'board' => $validated['board'] ?? null,
                'residential' => $request->boolean('residential'),
            ]);

            Notify::newSubmission($submission);

            return [$user, $submission];
        });

        Auth::login($user);

        return redirect()->route('rep.pending')
            ->with('success', __('ui.flash.registration_received'));
    }
}
