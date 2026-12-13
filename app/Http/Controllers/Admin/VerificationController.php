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
            return back()->with('error', __('ui.flash.already_reviewed_request'));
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
        \App\Support\Notify::verificationRequestDecided($verificationRequest->fresh());

        return back()->with('success', __('ui.flash.verification_request_rejected'));
    }

    public function show(Madrasah $madrasah)
    {
        $madrasah->load(['district', 'division', 'upazila', 'verificationHistories.user', 'linkCheck', 'representatives.user']);

        return view('admin.verification.show', ['madrasah' => $madrasah]);
    }

    /**
     * Set (or clear) the map coordinates — admin only. Reps may only
     * propose coordinates through an update request. A pin needs BOTH
     * values, so a half-filled pair is rejected; clearing both is
     * allowed (unknown stays empty, never guessed).
     */
    public function updateCoordinates(Request $request, Madrasah $madrasah)
    {
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'coordinates_source' => ['nullable', 'string', 'max:255'],
        ]);

        if (($validated['latitude'] === null) xor ($validated['longitude'] === null)) {
            return back()->withInput()
                ->withErrors(['latitude' => __('ui.admin.coordinates_both_required')]);
        }

        $clearing = $validated['latitude'] === null && $validated['longitude'] === null;

        $madrasah->update([
            'latitude' => $validated['latitude'] === null ? null : (float) $validated['latitude'],
            'longitude' => $validated['longitude'] === null ? null : (float) $validated['longitude'],
            // Clearing both coordinates also clears the source — a
            // stale source would otherwise claim the (now empty)
            // coordinates came from somewhere.
            'coordinates_source' => $clearing
                ? null
                : ($validated['coordinates_source'] ?? $madrasah->coordinates_source),
        ]);

        $note = $madrasah->latitude !== null
            ? 'স্থানাংক: '.$madrasah->latitude.', '.$madrasah->longitude
                .($madrasah->coordinates_source ? ' ('.$madrasah->coordinates_source.')' : '')
            : 'স্থানাংক সরানো হয়েছে';
        AdminLog::verifyHistory($madrasah, 'updated', $note);
        AdminLog::record('madrasah.coordinates', $madrasah, 'স্থানাংক হালনাগাদ: '.($madrasah->name_bn ?? $madrasah->name));

        return back()->with('success', __('ui.flash.coordinates_saved'));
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

        return back()->with('success', __('ui.flash.unverified'));
    }
}
