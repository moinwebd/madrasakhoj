<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Madrasah;
use App\Support\AdminLog;
use Illuminate\Http\Request;

/**
 * Verification management center (Phase 3): unverified + recently
 * verified madrasahs in one place, with a full verification history
 * per madrasah. Verify/unverify always writes a history row.
 */
class VerificationController extends Controller
{
    public function index()
    {
        return view('admin.verification.index', [
            'unverified' => Madrasah::where('verified', false)
                ->with(['district', 'division'])
                ->orderBy('created_at')->get(),
            'recentlyVerified' => Madrasah::where('verified', true)
                ->whereNotNull('last_verified_at')
                ->with(['district', 'division'])
                ->orderByDesc('last_verified_at')->limit(20)->get(),
            // Phase 2: verification requests from representatives.
            'pendingVerificationRequests' => \App\Models\VerificationRequest::pending()
                ->with(['madrasah.district', 'user'])->orderBy('created_at')->get(),
        ]);
    }

    /** Decline a representative's verification request (madrasah stays as-is). */
    public function rejectVerificationRequest(Request $request, \App\Models\VerificationRequest $verificationRequest)
    {
        $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);

        if ($verificationRequest->status !== 'pending') {
            return back()->with('error', 'এই অনুরোধটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $verificationRequest->update([
            'status' => 'rejected',
            'notes' => $request->input('notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        \App\Support\AdminLog::record(
            'verification-request.reject',
            $verificationRequest->madrasah,
            'যাচাইয়ের অনুরোধ বাতিল: '.($verificationRequest->madrasah->name_bn ?? $verificationRequest->madrasah->name)
        );

        return back()->with('success', 'যাচাইয়ের অনুরোধটি বাতিল করা হয়েছে।');
    }

    public function show(Madrasah $madrasah)
    {
        $madrasah->load(['district', 'division', 'upazila', 'verificationHistories.user', 'linkCheck', 'representatives.user']);

        return view('admin.verification.show', ['madrasah' => $madrasah]);
    }

    // Note: verifying uses the existing admin.madrasahs.verify route
    // (AdminController::verifyMadrasah) — it also writes the history
    // row and the activity log. Only unverify lives here.
    public function unverify(Request $request, Madrasah $madrasah)
    {
        $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);

        $madrasah->update(['verified' => false]);
        AdminLog::verifyHistory($madrasah, 'unverified', $request->input('notes'));
        AdminLog::record('madrasah.unverify', $madrasah, 'যাচাই বাতিল করা হয়েছে: '.($madrasah->name_bn ?? $madrasah->name));

        return back()->with('success', 'যাচাই বাতিল করা হয়েছে — মাদ্রাসাটি আর প্রকাশিত নয়।');
    }
}
