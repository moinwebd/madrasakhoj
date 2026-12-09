<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MadrasahUpdateRequest;
use App\Support\AdminLog;
use App\Support\UpdateRequestFields;
use Illuminate\Http\Request;

/**
 * Admin review of representative update requests (Phase 2). Approve
 * applies the proposed changes to the live madrasah and records a
 * verification-history row; reject leaves the profile untouched.
 * Only pending requests can be decided.
 */
class UpdateRequestController extends Controller
{
    public function index()
    {
        return view('admin.update-requests.index', [
            'pending' => MadrasahUpdateRequest::pending()
                ->with(['madrasah', 'user'])->orderByDesc('created_at')->get(),
            'decided' => MadrasahUpdateRequest::where('status', '!=', 'pending')
                ->with(['madrasah', 'user', 'reviewedBy'])->orderByDesc('reviewed_at')->limit(20)->get(),
            'labels' => UpdateRequestFields::LABELS,
        ]);
    }

    public function approve(Request $request, MadrasahUpdateRequest $updateRequest)
    {
        if ($updateRequest->status !== 'pending') {
            return back()->with('error', 'এই অনুরোধটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $madrasah = $updateRequest->madrasah;
        $changes = $updateRequest->changes ?? [];

        $madrasah->update($changes);

        $labels = collect(array_keys($changes))
            ->map(fn ($f) => UpdateRequestFields::LABELS[$f] ?? $f)
            ->implode(', ');

        $updateRequest->update([
            'status' => 'approved',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AdminLog::verifyHistory($madrasah, 'updated', 'প্রতিনিধির অনুরোধে তথ্য হালনাগাদ: '.$labels);
        AdminLog::record(
            'update-request.approve',
            $madrasah,
            'হালনাগাদের অনুরোধ অনুমোদন: '.($madrasah->name_bn ?? $madrasah->name).' — '.$labels
        );

        return back()->with('success', 'অনুরোধ অনুমোদন করা হয়েছে — পরিবর্তনগুলো প্রোফাইলে প্রয়োগ করা হয়েছে।');
    }

    public function reject(Request $request, MadrasahUpdateRequest $updateRequest)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($updateRequest->status !== 'pending') {
            return back()->with('error', 'এই অনুরোধটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $updateRequest->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AdminLog::record(
            'update-request.reject',
            $updateRequest->madrasah,
            'হালনাগাদের অনুরোধ বাতিল: '.($updateRequest->madrasah->name_bn ?? $updateRequest->madrasah->name)
        );

        return back()->with('success', 'অনুরোধটি বাতিল করা হয়েছে — প্রোফাইলে কোনো পরিবর্তন হয়নি।');
    }
}
