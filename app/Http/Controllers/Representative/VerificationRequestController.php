<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\VerificationRequest;
use App\Support\Notify;
use Illuminate\Http\Request;

/**
 * Verification requests (Phase 2). A representative asks for their
 * madrasah to be verified; the request appears in the admin
 * verification center (/admin/jachai). One pending request at a time.
 */
class VerificationRequestController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function store(Request $request, Madrasah $madrasah)
    {
        $this->representativeMadrasah($request, $madrasah);

        if ($madrasah->verified) {
            return back()->with('error', __('ui.flash.already_verified'));
        }

        if ($madrasah->verificationRequests()->pending()->exists()) {
            return back()->with('error', __('ui.flash.verification_request_pending'));
        }

        $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);

        $verificationRequest = VerificationRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'notes' => $request->input('notes'),
        ]);

        Notify::newVerificationRequest($verificationRequest);

        return back()->with('success', __('ui.flash.verification_request_submitted'));
    }
}
