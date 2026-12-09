<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LinkCheck;

/**
 * Broken-link report (Phase 3). Results come only from the
 * `madrasakhoj:check-links` command — this page never checks links
 * itself, so it stays fast.
 */
class LinkCheckController extends Controller
{
    public function index()
    {
        return view('admin.links.index', [
            'broken' => LinkCheck::with('madrasah')
                ->whereIn('status', ['broken', 'unreachable'])
                ->orderByDesc('checked_at')->get(),
            'okCount' => LinkCheck::where('status', 'ok')->count(),
            'lastChecked' => LinkCheck::max('checked_at'),
        ]);
    }
}
