<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;

/** Admin activity log viewer (Phase 3). */
class ActivityLogController extends Controller
{
    public function index()
    {
        return view('admin.activity.index', [
            'logs' => ActivityLog::with('user')->orderByDesc('created_at')->paginate(50),
        ]);
    }
}
