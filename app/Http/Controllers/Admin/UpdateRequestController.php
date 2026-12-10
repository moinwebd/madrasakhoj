<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MadrasahUpdateRequest;
use App\Support\AdminLog;
use App\Support\Notify;
use App\Support\UpdateRequestFields;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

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
            'labels' => collect(UpdateRequestFields::EDITABLE)
                ->mapWithKeys(fn ($f) => [$f => UpdateRequestFields::label($f)])->all(),
        ]);
    }

    public function approve(Request $request, MadrasahUpdateRequest $updateRequest)
    {
        if ($updateRequest->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_request'));
        }

        $madrasah = $updateRequest->madrasah;

        // Never trust the stored JSON blindly: drop anything outside
        // the editable set, then re-validate what is left against
        // the ONE shared rule set — a value that no longer passes
        // (e.g. stored before a limit tightened) must not be applied.
        $changes = array_intersect_key(
            $updateRequest->changes ?? [],
            array_flip(UpdateRequestFields::EDITABLE)
        );

        $validator = Validator::make($changes, UpdateRequestFields::rules());
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        $changes = $validator->validated();

        DB::transaction(function () use ($updateRequest, $madrasah, $changes, $request) {
            $madrasah->update($changes);

            $updateRequest->update([
                'status' => 'approved',
                'admin_notes' => $request->input('admin_notes'),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $labels = collect(array_keys($changes))
                ->map(fn ($f) => UpdateRequestFields::label($f))
                ->implode(', ');

            AdminLog::verifyHistory($madrasah, 'updated', 'প্রতিনিধির অনুরোধে তথ্য হালনাগাদ: '.$labels);
            AdminLog::record(
                'update-request.approve',
                $madrasah,
                'হালনাগাদের অনুরোধ অনুমোদন: '.($madrasah->name_bn ?? $madrasah->name).' — '.$labels
            );
        });

        // The rep who filed it gets an in-app notification + queued email.
        Notify::updateRequestDecided($updateRequest->fresh());

        return back()->with('success', __('ui.flash.update_request_approved'));
    }

    public function reject(Request $request, MadrasahUpdateRequest $updateRequest)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($updateRequest->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_request'));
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

        Notify::updateRequestDecided($updateRequest->fresh());

        return back()->with('success', __('ui.flash.update_request_rejected'));
    }
}
