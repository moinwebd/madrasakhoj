<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminLog;
use App\Support\Backup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Backup & restore (Phase 3). Backups live in
 * storage/app/private/backups/ — never public. Download and restore
 * are admin-only; restore replaces the whole database and needs the
 * confirmation checkbox.
 */
class BackupController extends Controller
{
    public function index()
    {
        return view('admin.backups.index', [
            'backups' => Backup::listBackups(),
        ]);
    }

    public function download(string $name)
    {
        $path = Backup::resolvePath($name);
        if ($path === null) {
            abort(404);
        }

        AdminLog::record('backup.download', null, 'ব্যাকআপ ডাউনলোড করা হয়েছে: '.$name);

        return response()->download($path);
    }

    public function restoreUpload(Request $request)
    {
        // Database restore replaces the whole database — super_admin
        // only. Other admins get a 404 (same as an unknown URL).
        if (! $request->user()?->isSuperAdmin()) {
            abort(404);
        }

        $request->validate([
            'backup' => ['required', 'file', 'mimes:sql', 'max:10240'],
            'confirm' => ['accepted'],
        ]);

        $name = 'upload-'.now()->format('Y-m-d-His').'.sql';
        // The 'local' disk root is already storage/app/private, so the
        // path is 'backups' (not 'private/backups' — that double-nested
        // and the file never landed where Backup::directory() looks).
        $request->file('backup')->storeAs('backups', $name);
        $path = Backup::directory().'/'.$name;

        try {
            Backup::restore($path);
        } catch (\RuntimeException $e) {
            if (is_file($path)) {
                unlink($path);
            }

            return back()->with('error', $e->getMessage());
        }

        AdminLog::record('backup.restore', null, 'আপলোড করা ফাইল থেকে ডাটাবেস রিস্টোর করা হয়েছে: '.$name);

        return redirect()->route('admin.dashboard')
            ->with('success', __('ui.flash.restore_done'));
    }

    /** Create a backup now (runs the artisan command). */
    public function create()
    {
        Artisan::call('madrasakhoj:backup');
        AdminLog::record('backup.create', null, 'অ্যাডমিন প্যানেল থেকে ব্যাকআপ তৈরি করা হয়েছে।');

        return back()->with('success', __('ui.flash.backup_created'));
    }
}
