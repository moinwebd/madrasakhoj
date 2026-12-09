<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Models\VerificationRequest;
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
            return back()->with('error', 'এই মাদ্রাসাটি ইতিমধ্যে যাচাই করা হয়েছে।');
        }

        if ($madrasah->verificationRequests()->pending()->exists()) {
            return back()->with('error', 'যাচাইয়ের অনুরোধ ইতিমধ্যে জমা আছে — অ্যাডমিনের সিদ্ধান্তের অপেক্ষায় আছে।');
        }

        $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);

        VerificationRequest::create([
            'madrasah_id' => $madrasah->id,
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'notes' => $request->input('notes'),
        ]);

        return back()->with('success', 'যাচাইয়ের অনুরোধ জমা হয়েছে — অ্যাডমিন যাচাই কেন্দ্রে দেখে সিদ্ধান্ত নেবেন।');
    }
}
