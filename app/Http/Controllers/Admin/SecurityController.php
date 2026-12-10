<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

/**
 * Security page (Settings → Security): the real recent admin login
 * attempts — successes and failures with IP + time, from the
 * activity log. No fake statistics, no placeholder content.
 */
class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $attempts = ActivityLog::with('user')
            ->whereIn('action', ['auth.login', 'auth.login_failed'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.security.index', [
            'attempts' => $attempts,
        ]);
    }
}
