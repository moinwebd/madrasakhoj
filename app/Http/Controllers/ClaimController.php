<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\Submission;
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

        // One pending claim per madrasah — a second claim while the
        // first is still awaiting review adds nothing but noise.
        $pendingClaim = Submission::where('kind', 'claim')
            ->where('madrasah_id', $madrasah->id)
            ->where('status', 'pending')
            ->exists();
        if ($pendingClaim) {
            return back()->withInput()->with('error', 'এই মাদ্রাসার একটি দাবি ইতিমধ্যে অপেক্ষমাণ আছে — অ্যাডমিনের সিদ্ধান্তের অপেক্ষায় থাকুন।');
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
}
