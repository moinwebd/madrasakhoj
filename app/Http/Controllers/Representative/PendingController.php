<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * "Awaiting approval" page for registered representatives whose
 * madrasah submission has not been decided yet (/protinidhi/apekkha).
 * Guarded by 'auth' only — a pending rep has no approved link yet,
 * so the 'rep' middleware would 403 them. Shows the submission
 * status and, when rejected, the admin's reason (admin_notes).
 */
class PendingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // An approved rep never needs this page.
        if ($user->isRepresentative()) {
            return redirect()->route('rep.dashboard');
        }

        $submission = $user->latestRegistrationSubmission();

        return view('representatives.pending', [
            'submission' => $submission,
        ]);
    }
}
