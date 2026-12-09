<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\Madrasah;

/**
 * Admin skeleton (read-only for now).
 *
 * TODO before any live deploy: add authentication (Laravel Breeze or
 * Fortify) and put these routes behind `auth` middleware. No verify /
 * approve / delete action exists yet on purpose — the dashboard only
 * lists what needs attention.
 */
class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'totalMadrasahs' => Madrasah::count(),
            'verifiedMadrasahs' => Madrasah::where('verified', true)->count(),
            'unverifiedMadrasahs' => Madrasah::where('verified', false)->get(),
            'pendingJobs' => Job::where('status', 'pending')->with('madrasah')->get(),
            'approvedJobs' => Job::where('status', 'approved')->count(),
            'flaggedMadrasahs' => Madrasah::whereNotNull('data_notes')->get(),
        ]);
    }
}
