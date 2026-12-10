<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Madrasah;
use App\Models\Report;
use App\Models\Submission;
use App\Support\AdminLog;
use App\Support\SubmissionReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Madrasah Management — separate table pages (not one giant page):
 * All Madrasahs lives in AdminController::madrasahs; this controller
 * owns Pending Approvals, Approved, Rejected, Claims, Reported
 * Information, plus the admin Edit/Delete of a madrasah.
 *
 * Every count, badge and row comes from the real database. Status
 * badges are Pending / Approved / Rejected with consistent colors.
 */
class MadrasahManagementController extends Controller
{
    /** Pending Approvals — new-madrasah submissions awaiting a decision. */
    public function pending(Request $request)
    {
        $submissions = Submission::with(['district', 'upazila', 'submitter'])
            ->where('kind', 'new_madrasah')->where('status', 'pending')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('name_bn', 'like', $term)->orWhere('name', 'like', $term);
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('district'), fn ($q) => $q->where('district_id', $request->input('district')))
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        return view('admin.madrasahs.pending', [
            'submissions' => $submissions,
            'districts' => \App\Models\District::orderBy('name_bn')->get(['id', 'name_bn', 'name_en']),
            'filters' => $request->only(['q', 'type', 'district']),
        ]);
    }

    /** Bulk approve / reject on the Pending page (checkboxes). */
    public function bulk(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:submissions,id'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $submissions = Submission::whereIn('id', $validated['ids'])
            ->where('kind', 'new_madrasah')->where('status', 'pending')->get();

        $done = 0;
        $blocked = [];
        foreach ($submissions as $submission) {
            try {
                if ($validated['action'] === 'approve') {
                    SubmissionReview::approve($submission, $request->user(), $validated['admin_notes'] ?? null);
                } else {
                    SubmissionReview::reject($submission, $request->user(), $validated['admin_notes'] ?? null);
                }
                $done++;
            } catch (\RuntimeException $e) {
                // Duplicate guard: leave this one pending, keep going.
                $blocked[] = ($submission->name_bn ?? $submission->name ?? '#'.$submission->id);
            }
        }

        $message = $validated['action'] === 'approve'
            ? __('ui.flash.bulk_approved', ['count' => $done])
            : __('ui.flash.bulk_rejected', ['count' => $done]);

        if ($blocked !== []) {
            $message .= ' '.__('ui.flash.bulk_blocked', ['names' => implode(', ', $blocked)]);
        }

        return back()->with('success', $message);
    }

    /** Approved Madrasahs — verified and publicly visible. */
    public function approved(Request $request)
    {
        $query = Madrasah::with(['district', 'division', 'upazila'])
            ->where('verified', true)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('name_bn', 'like', $term)->orWhere('name', 'like', $term);
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('division'), fn ($q) => $q->where('division_id', $request->input('division')))
            ->when($request->filled('district'), fn ($q) => $q->where('district_id', $request->input('district')))
            ->when($request->filled('upazila'), fn ($q) => $q->where('upazila_id', $request->input('upazila')));

        match ($request->input('sort', 'newest')) {
            'oldest' => $query->orderBy('created_at'),
            'name_asc' => $query->orderBy('name_bn'),
            'name_desc' => $query->orderByDesc('name_bn'),
            default => $query->orderByDesc('created_at'),
        };

        return view('admin.madrasahs.approved', [
            'madrasahs' => $query->paginate(20)->withQueryString(),
            'divisions' => Division::orderBy('name_bn')->get(['id', 'name_bn', 'name_en']),
            'districts' => \App\Models\District::orderBy('name_bn')->get(['id', 'name_bn', 'name_en']),
            'upazilas' => \App\Models\Upazila::orderBy('name_bn')->get(['id', 'name_bn', 'name_en', 'district_id']),
            'filters' => $request->only(['q', 'type', 'division', 'district', 'upazila', 'sort']),
        ]);
    }

    /** Rejected Madrasahs — rejected submissions with the admin's reason (admin_notes). */
    public function rejected(Request $request)
    {
        $submissions = Submission::with(['district', 'upazila', 'submitter', 'reviewer'])
            ->where('kind', 'new_madrasah')->where('status', 'rejected')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('name_bn', 'like', $term)->orWhere('name', 'like', $term);
                });
            })
            ->orderByDesc('reviewed_at')
            ->paginate(20)->withQueryString();

        return view('admin.madrasahs.rejected', [
            'submissions' => $submissions,
            'filters' => $request->only(['q']),
        ]);
    }

    /** Claim Requests — "এই প্রোফাইলটি আমার" submissions, any status. */
    public function claims(Request $request)
    {
        $submissions = Submission::with(['madrasah', 'district', 'submitter', 'reviewer'])
            ->where('kind', 'claim')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        return view('admin.madrasahs.claims', [
            'submissions' => $submissions,
            'filters' => $request->only(['status']),
        ]);
    }

    /** Reported Information — public wrong-info reports + rep correction requests. */
    public function reports(Request $request)
    {
        $reports = Report::with(['madrasah', 'reviewer'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'resolved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        // Rep correction requests (update requests) — the other half of
        // "reported information": a rep asking for a correction.
        $updateRequests = \App\Models\MadrasahUpdateRequest::with(['madrasah', 'user'])
            ->orderByDesc('created_at')->limit(10)->get();

        return view('admin.madrasahs.reports', [
            'reports' => $reports,
            'updateRequests' => $updateRequests,
            'filters' => $request->only(['status']),
        ]);
    }

    public function resolveReport(Request $request, Report $report)
    {
        if ($report->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $report->update([
            'status' => 'resolved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        AdminLog::record('report.resolve', $report->madrasah, 'তথ্য-ভুল রিপোর্ট সমাধান হয়েছে: '.Str::limit($report->message, 80));

        return back()->with('success', __('ui.flash.report_resolved'));
    }

    public function rejectReport(Request $request, Report $report)
    {
        if ($report->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed'));
        }

        $report->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        AdminLog::record('report.reject', $report->madrasah, 'তথ্য-ভুল রিপোর্ট বাতিল করা হয়েছে: '.Str::limit($report->message, 80));

        return back()->with('success', __('ui.flash.report_rejected'));
    }

    /** Admin edit form — admins CAN edit name/type/district/EIIN (reps cannot). */
    public function edit(Madrasah $madrasah)
    {
        $madrasah->load(['district', 'division', 'upazila']);

        return view('admin.madrasahs.edit', [
            'madrasah' => $madrasah,
            'types' => Madrasah::TYPES,
            'genders' => Madrasah::GENDERS,
            'levels' => Madrasah::LEVELS,
            'divisions' => Division::orderBy('name_bn')->get(),
            'districts' => \App\Models\District::orderBy('name_bn')->get(),
            'upazilas' => \App\Models\Upazila::orderBy('name_bn')->get(),
        ]);
    }

    public function update(Request $request, Madrasah $madrasah)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:madrasahs,slug,'.$madrasah->id],
            'type' => ['required', 'in:' . implode(',', array_keys(Madrasah::TYPES))],
            'district_id' => ['required', 'exists:districts,id'],
            'upazila_id' => ['nullable', 'exists:upazilas,id'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'founded_year' => ['nullable', 'integer', 'min:1700', 'max:' . date('Y')],
            'eiin' => ['nullable', 'string', 'max:20'],
            'level' => ['nullable', 'in:' . implode(',', array_keys(Madrasah::LEVELS))],
            'gender' => ['nullable', 'in:' . implode(',', array_keys(Madrasah::GENDERS))],
            'muhtamim' => ['nullable', 'string', 'max:255'],
            'teachers_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'students_count' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'departments' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'string', 'max:2000'],
            'boards' => ['nullable', 'string', 'max:1000'],
            'admission_info' => ['nullable', 'string', 'max:2000'],
            'verified' => ['nullable', 'boolean'],
        ]);

        $validated['division_id'] = $validated['district_id']
            ? \App\Models\District::find($validated['district_id'])?->division_id
            : null;
        $validated['residential'] = $request->boolean('residential');
        $validated['admission_open'] = $request->boolean('admission_open');

        $madrasah->update($validated);
        AdminLog::record('madrasah.edit', $madrasah, 'মাদ্রাসা সম্পাদনা করা হয়েছে: '.($madrasah->name_bn ?? $madrasah->name));

        return redirect()->route('admin.madrasahs.show', $madrasah)
            ->with('success', __('ui.flash.madrasah_updated'));
    }

    /**
     * Delete a madrasah — inside a transaction. Most dependents are
     * removed by FK cascades (jobs, reviews, representatives, update
     * / cover / verification requests, contact clicks, premium
     * requests, histories, link checks); submissions and notices
     * null out their madrasah_id. Cover/logo files are removed
     * from storage by hand. The user account itself is never deleted.
     */
    public function destroy(Request $request, Madrasah $madrasah)
    {
        $name = $madrasah->name_bn ?? $madrasah->name;

        DB::transaction(function () use ($madrasah) {
            if ($madrasah->cover_image_path) {
                Storage::disk('public')->delete($madrasah->cover_image_path);
            }
            if ($madrasah->logo_image_path) {
                Storage::disk('public')->delete($madrasah->logo_image_path);
            }
            $madrasah->delete();
        });

        AdminLog::record('madrasah.delete', null, 'মাদ্রাসা মোছা হয়েছে: '.$name);

        return redirect()->route('admin.madrasahs.index')
            ->with('success', __('ui.flash.madrasah_deleted'));
    }
}
