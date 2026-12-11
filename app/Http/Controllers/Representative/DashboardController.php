<?php

namespace App\Http\Controllers\Representative;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Representative\Concerns\ResolvesRepresentativeMadrasah;
use App\Models\Madrasah;
use App\Support\ProfileCompletion;
use Illuminate\Http\Request;

/**
 * Representative dashboard overview (Phase 2 portal, /protinidhi).
 * The overview shows ONLY the summary: welcome + approval status,
 * compact stat cards from real data, the profile status, recent
 * activity and important notifications. Everything else (edit form,
 * logo/cover uploads, notices, jobs) lives on its own page now —
 * see RepMadrasahController, RepNoticeController, RepJobController
 * and RepAccountController.
 */
class DashboardController extends Controller
{
    use ResolvesRepresentativeMadrasah;

    public function index(Request $request)
    {
        $madrasahs = $this->myMadrasahs($request);

        $madrasah = null;
        if ($request->filled('madrasah')) {
            $madrasah = $madrasahs->firstWhere('id', (int) $request->input('madrasah'));
        }
        $madrasah ??= $madrasahs->first();

        if (! $madrasah) {
            return view('representatives.dashboard', [
                'madrasahs' => $madrasahs,
                'madrasah' => null,
                'completion' => null,
                'clicks' => ['phone' => 0, 'email' => 0, 'website' => 0],
                'pendingUpdateRequests' => collect(),
                'pendingCoverRequests' => collect(),
                'pendingLogoRequests' => collect(),
                'pendingVerification' => null,
                'recentActivity' => collect(),
                'notifications' => collect(),
                'unreadNotifications' => 0,
                'activePremiums' => collect(),
                'pendingPremiumRequests' => collect(),
            ]);
        }

        $madrasah->load(['district', 'division', 'upazila']);

        $recentUpdateRequests = $madrasah->updateRequests()
            ->with('user')->orderByDesc('created_at')->limit(5)->get();
        $recentNotices = $madrasah->notices()->orderByDesc('created_at')->limit(3)->get();
        $recentJobs = $madrasah->jobs()->orderByDesc('created_at')->limit(3)->get();

        return view('representatives.dashboard', [
            'madrasahs' => $madrasahs,
            'madrasah' => $madrasah,
            'completion' => ProfileCompletion::for($madrasah),
            'clicks' => $madrasah->contactClickCounts(),
            'pendingUpdateRequests' => $madrasah->updateRequests()->pending()->orderByDesc('created_at')->get(),
            'pendingCoverRequests' => $madrasah->coverRequests()
                ->pending()->ofKind('cover')->with('user')->orderByDesc('created_at')->get(),
            'pendingLogoRequests' => $madrasah->coverRequests()
                ->pending()->ofKind('logo')->with('user')->orderByDesc('created_at')->get(),
            'pendingVerification' => $madrasah->verificationRequests()->pending()->first(),
            'recentActivity' => $this->recentActivity($recentUpdateRequests, $recentNotices, $recentJobs),
            'notifications' => $request->user()->notifications()->orderByDesc('created_at')->limit(5)->get(),
            'unreadNotifications' => $request->user()->unreadNotifications()->count(),
            // Premium listings (advertising): active placements + pending requests.
            'activePremiums' => $madrasah->premiumRequests()->active()->with('plan')->get(),
            'pendingPremiumRequests' => $madrasah->premiumRequests()->pending()->with('plan')->get(),
        ]);
    }

    /**
     * One merged, newest-first activity feed from the rep's own
     * recent update requests, notices and jobs. Each item carries
     * a type, a label, a status and a link — the view only renders
     * it, so nothing here can invent data.
     */
    protected function recentActivity($updateRequests, $notices, $jobs)
    {
        $items = collect();

        foreach ($updateRequests as $r) {
            $items->push([
                'type' => 'update',
                'title' => __('ui.rep.activity_update_request'),
                'detail' => collect(array_keys($r->changes ?? []))
                    ->map(fn ($f) => \App\Support\UpdateRequestFields::label($f))->implode(', '),
                'status' => $r->status,
                'date' => $r->created_at,
                'url' => route('rep.update-requests.create', $r->madrasah_id),
            ]);
        }

        foreach ($notices as $notice) {
            $items->push([
                'type' => 'notice',
                'title' => __('ui.rep.activity_notice'),
                'detail' => $notice->title,
                'status' => $notice->status,
                'date' => $notice->created_at,
                'url' => route('rep.notices.show', [$notice->madrasah_id, $notice]),
            ]);
        }

        foreach ($jobs as $job) {
            $items->push([
                'type' => 'job',
                'title' => __('ui.rep.activity_job'),
                'detail' => $job->title,
                'status' => $job->status,
                'date' => $job->created_at,
                'url' => route('rep.jobs.index', $job->madrasah_id),
            ]);
        }

        return $items->sortByDesc('date')->values()->take(6);
    }
}
