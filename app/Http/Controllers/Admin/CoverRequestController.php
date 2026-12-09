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
            return back()->with('error', 'এই অনুরোধটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        $madrasah = $coverRequest->madrasah;
        $disk = Storage::disk('public');

        if (! $coverRequest->path || ! $disk->exists($coverRequest->path)) {
            return back()->with('error', 'অপেক্ষমাণ ছবির ফাইলটি পাওয়া যায়নি — অনুরোধটি অনুমোদন করা হয়নি।');
        }

        // Move covers/pending/xxx.webp → covers/xxx.webp.
        $newPath = 'covers/'.basename($coverRequest->path);
        if (! $disk->move($coverRequest->path, $newPath)) {
            return back()->with('error', 'ছবি সরানো যায়নি — আবার চেষ্টা করুন।');
        }

        $oldPath = $madrasah->cover_image_path;
        $madrasah->update([
            'cover_image_path' => $newPath,
            'cover_image_width' => $coverRequest->width,
            'cover_image_height' => $coverRequest->height,
        ]);
        CoverImage::delete($oldPath);

        $coverRequest->update([
            'path' => $newPath,
            'status' => 'approved',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AdminLog::verifyHistory($madrasah, 'updated', 'প্রতিনিধির অনুরোধে কভার ছবি বদলানো হয়েছে');
        AdminLog::record(
            'cover-request.approve',
            $madrasah,
            'কভার ছবির অনুরোধ অনুমোদন: '.($madrasah->name_bn ?? $madrasah->name)
        );

        return back()->with('success', 'কভার ছবির অনুরোধ অনুমোদন করা হয়েছে — নতুন ছবিটি এখন প্রোফাইলে দেখাবে।');
    }

    public function reject(Request $request, CoverRequest $coverRequest)
    {
        $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);

        if ($coverRequest->status !== 'pending') {
            return back()->with('error', 'এই অনুরোধটি ইতিমধ্যে পর্যালোচনা করা হয়েছে।');
        }

        CoverImage::delete($coverRequest->path);

        $coverRequest->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AdminLog::record(
            'cover-request.reject',
            $coverRequest->madrasah,
            'কভার ছবির অনুরোধ বাতিল: '.($coverRequest->madrasah->name_bn ?? $coverRequest->madrasah->name)
        );

        return back()->with('success', 'অনুরোধটি বাতিল করা হয়েছে — আগের কভার ছবিই থাকবে।');
    }
}
