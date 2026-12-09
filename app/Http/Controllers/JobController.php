<?php

namespace App\Http\Controllers;

use App\Models\Job;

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
}
