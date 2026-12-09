<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\JobApplication;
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
     * Simple job application (Phase 2). Stored in the database only — no
     * email is sent (BDIX plans forbid bulk SMTP). The admin reads
     * applications in /admin.
     */
    public function apply(Request $request, int $id)
    {
        $job = Job::approved()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        JobApplication::create(array_merge($validated, ['job_id' => $job->id]));

        return redirect()->route('jobs.show', $job->id)->with(
            'success',
            'আপনার আবেদন জমা হয়েছে। মাদ্রাসা কর্তৃপক্ষ প্রয়োজনে আপনার সঙ্গে যোগাযোগ করবেন।'
        );
    }
}
