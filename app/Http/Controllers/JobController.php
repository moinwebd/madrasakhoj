<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\JobApplication;
use App\Support\Notify;
use Illuminate\Http\Request;

class JobController extends Controller
{
    /** Jobs listing — only admin-approved jobs are public. No fake jobs. */
    public function index()
    {
        $jobs = Job::approved()->with(['madrasah', 'district'])
            ->orderByDesc('created_at')->paginate(20);

        return view('jobs.index', compact('jobs'));
    }

    public function show(int $id)
    {
        $job = Job::approved()->with(['madrasah', 'district'])->findOrFail($id);

        return view('jobs.show', compact('job'));
    }

    /**
     * Simple job application (Phase 2). Stored in the database; the
     * admin + the madrasah's reps are notified in-app, and a queued
     * email goes out (live mail needs MAIL_* from Brevo/Resend —
     * BDIX plans forbid bulk SMTP, so nothing is sent directly).
     */
    public function apply(Request $request, int $id)
    {
        $job = Job::approved()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $application = JobApplication::create(array_merge($validated, ['job_id' => $job->id]));

        // Admins + this madrasah's reps get an in-app notification;
        // admins (and reps, if any) also get a queued email.
        Notify::newJobApplication($application);

        return redirect()->route('jobs.show', $job->id)->with(
            'success',
            __('ui.flash.job_applied')
        );
    }
}
