<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\MadrasahRepresentative;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Support\Notify;
use Illuminate\Http\Request;

/**
 * "এই প্রোফাইলটি আমার" — claim a madrasah profile (Phase 2).
 *
 * A claim only creates a pending review request. It NEVER changes the
 * profile — not on submit, not even when the admin approves it. The admin
 * contacts the claimant separately to verify ownership.
 */
class ClaimController extends Controller
{
    public function create(string $slug)
    {
        $madrasah = Madrasah::where('slug', $slug)->where('verified', true)->firstOrFail();

        return view('claims.create', compact('madrasah'));
    }

    public function store(Request $request, string $slug)
    {
        $madrasah = Madrasah::where('slug', $slug)->where('verified', true)->firstOrFail();

        $validated = $request->validate([
            'claimant_name' => ['required', 'string', 'max:255'],
            'claimant_phone' => ['nullable', 'string', 'max:50', 'required_without:claimant_email'],
            'claimant_email' => ['nullable', 'email', 'max:255', 'required_without:claimant_phone'],
            'relation' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        // Already claimed: an approved representative or an approved
        // claim exists — no further claims for this profile.
        $alreadyClaimed = MadrasahRepresentative::where('madrasah_id', $madrasah->id)
            ->where('status', 'approved')->exists()
            || Submission::where('kind', 'claim')->where('madrasah_id', $madrasah->id)
                ->where('status', 'approved')->exists();
        if ($alreadyClaimed) {
            return back()->withInput()->with('error', __('ui.flash.claim_already_claimed'));
        }

        // One pending claim per madrasah, and the same phone/email
        // cannot file twice for the same madrasah.
        $duplicate = Submission::where('kind', 'claim')
            ->where('madrasah_id', $madrasah->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where(fn ($q) => $q
                ->when($validated['claimant_phone'] ?? null, fn ($q, $v) => $q->orWhere('claimant_phone', $v))
                ->when($validated['claimant_email'] ?? null, fn ($q, $v) => $q->orWhere('claimant_email', $v)))
            ->exists();
        $pendingClaim = Submission::where('kind', 'claim')
            ->where('madrasah_id', $madrasah->id)
            ->where('status', 'pending')
            ->exists();
        if ($duplicate || $pendingClaim) {
            return back()->withInput()->with('error', __('ui.flash.claim_duplicate'));
        }

        $claim = Submission::create(array_merge($validated, [
            'kind' => 'claim',
            'status' => 'pending',
            'madrasah_id' => $madrasah->id,
        ]));

        Notify::newClaim($claim);

        return redirect()->route('madrasahs.show', $madrasah->slug)->with(
            'success',
            __('ui.flash.claim_received')
        );
    }

    /** Signed link sent after approval: create the account and link
     *  as approved representative in one step. */
    public function accept(Request $request, Submission $submission)
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($submission->kind === 'claim' && $submission->status === 'approved' && $submission->madrasah_id, 404);

        if (Auth::check()) {
            $this->link($submission, Auth::user());
            return redirect()->route('rep.dashboard')->with('success', __('ui.flash.claim_linked'));
        }
        return view('claims.accept', ['submission' => $submission, 'madrasah' => $submission->madrasah]);
    }

    public function acceptStore(Request $request, Submission $submission)
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($submission->kind === 'claim' && $submission->status === 'approved' && $submission->madrasah_id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = DB::transaction(function () use ($validated, $submission) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $user->is_admin = false;
            $user->role = 'representative';
            $user->save();
            $this->link($submission, $user);
            return $user;
        });

        Auth::login($user);
        return redirect()->route('rep.dashboard')->with('success', __('ui.flash.claim_linked'));
    }

    protected function link(Submission $submission, User $user): void
    {
        MadrasahRepresentative::firstOrCreate(
            ['user_id' => $user->id, 'madrasah_id' => $submission->madrasah_id],
            ['status' => 'approved', 'approved_by' => $submission->reviewed_by, 'approved_at' => now()]
        );
        $submission->update(['user_id' => $user->id]);
    }
}
