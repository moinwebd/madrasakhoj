<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoverRequest;
use App\Support\AdminLog;
use App\Support\CoverImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Admin review of representative cover requests (Phase 2). Approve
 * moves the pending WebP from covers/pending/ to covers/ and swaps
 * it in as the live cover (deleting the old one). Reject deletes the
 * pending file. The live cover never changes on upload — only here.
 */
class CoverRequestController extends Controller
{
    public function index()
    {
        return view('admin.cover-requests.index', [
            'pending' => CoverRequest::pending()
                ->with(['madrasah', 'user'])->orderByDesc('created_at')->get(),
            'decided' => CoverRequest::where('status', '!=', 'pending')
                ->with(['madrasah', 'user', 'reviewedBy'])->orderByDesc('reviewed_at')->limit(20)->get(),
        ]);
    }

    public function approve(Request $request, CoverRequest $coverRequest)
    {
        if ($coverRequest->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_request'));
        }

        $madrasah = $coverRequest->madrasah;
        $disk = Storage::disk('public');

        if (! $coverRequest->path || ! $disk->exists($coverRequest->path)) {
            return back()->with('error', __('ui.flash.cover_request_file_missing'));
        }

        // A stale pending request must not overwrite a newer live
        // image: if the live file of this kind was written AFTER the
        // request was filed, refuse and let the admin re-review. When
        // the comparison cannot be made (no live file, or its mtime
        // is unreadable), allow the approval.
        $isLogo = $coverRequest->kind === 'logo';
        $livePath = $isLogo ? $madrasah->logo_image_path : $madrasah->cover_image_path;
        if ($livePath && $disk->exists($livePath)) {
            $liveModified = $disk->lastModified($livePath);
            if ($liveModified !== false && $liveModified > $coverRequest->created_at->timestamp) {
                return back()->with('error', 'এই অনুরোধের পর লাইভ '.($isLogo ? 'লোগো' : 'কভার ছবি').' বদলানো হয়েছে — পুরোনো অনুরোধটি দিয়ে নতুন ছবিটি মুছে ফেলা যাবে না। অনুরোধটি বাতিল করুন বা নতুন করে যাচাই করুন।');
            }
        }

        // Move covers/pending/xxx.webp → covers/xxx.webp (or the
        // logos/ equivalent for a logo request).
        $base = $isLogo ? 'logos' : 'covers';
        $newPath = $base.'/'.basename($coverRequest->path);
        if (! $disk->move($coverRequest->path, $newPath)) {
            return back()->with('error', __('ui.flash.cover_remove_failed'));
        }

        if ($isLogo) {
            $oldPath = $madrasah->logo_image_path;
            $madrasah->update([
                'logo_image_path' => $newPath,
                'logo_image_width' => $coverRequest->width,
                'logo_image_height' => $coverRequest->height,
            ]);
        } else {
            $oldPath = $madrasah->cover_image_path;
            $madrasah->update([
                'cover_image_path' => $newPath,
                'cover_image_width' => $coverRequest->width,
                'cover_image_height' => $coverRequest->height,
            ]);
        }
        CoverImage::delete($oldPath);

        $coverRequest->update([
            'path' => $newPath,
            'status' => 'approved',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AdminLog::verifyHistory($madrasah, 'updated', $isLogo ? 'প্রতিনিধির অনুরোধে লোগো বদলানো হয়েছে' : 'প্রতিনিধির অনুরোধে কভার ছবি বদলানো হয়েছে');
        AdminLog::record(
            $isLogo ? 'logo-request.approve' : 'cover-request.approve',
            $madrasah,
            ($isLogo ? 'লোগোর অনুরোধ অনুমোদন: ' : 'কভার ছবির অনুরোধ অনুমোদন: ').($madrasah->name_bn ?? $madrasah->name)
        );
        \App\Support\Notify::coverRequestDecided($coverRequest->fresh());

        return back()->with('success', __('ui.flash.'.($isLogo ? 'logo_request_approved' : 'cover_request_approved')));
    }

    public function reject(Request $request, CoverRequest $coverRequest)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($coverRequest->status !== 'pending') {
            return back()->with('error', __('ui.flash.already_reviewed_request'));
        }

        CoverImage::delete($coverRequest->path);

        $coverRequest->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $isLogo = $coverRequest->kind === 'logo';
        AdminLog::record(
            $isLogo ? 'logo-request.reject' : 'cover-request.reject',
            $coverRequest->madrasah,
            ($isLogo ? 'লোগোর অনুরোধ বাতিল: ' : 'কভার ছবির অনুরোধ বাতিল: ').($coverRequest->madrasah->name_bn ?? $coverRequest->madrasah->name)
        );
        \App\Support\Notify::coverRequestDecided($coverRequest->fresh());

        return back()->with('success', __('ui.flash.'.($isLogo ? 'logo_request_rejected' : 'cover_request_rejected')));
    }
}
