<?php

namespace App\Support;

use App\Mail\ChatMessageMail;
use App\Mail\CoverDecisionMail;
use App\Mail\JobApplicationMail;
use App\Mail\JobDecisionMail;
use App\Mail\JobMail;
use App\Mail\NewSubmissionMail;
use App\Mail\NoticeDecisionMail;
use App\Mail\PremiumDecisionMail;
use App\Mail\PremiumExpiryWarningMail;
use App\Mail\PremiumRequestMail;
use App\Mail\SubmissionDecisionMail;
use App\Mail\UpdateRequestDecisionMail;
use App\Mail\VerificationDecisionMail;
use App\Models\CoverRequest;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Madrasah;
use App\Models\MadrasahUpdateRequest;
use App\Models\Message;
use App\Models\PremiumRequest;
use App\Models\Review;
use App\Models\Submission;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\MadrasaKhojNotification;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Notification fan-out for MadrasaKhoj.
 *
 * Every event has ONE method here so controllers stay one line and
 * the recipient rules live in one place:
 * - admins: every User with is_admin (in-app notification; key
 *   events also get a queued email via mailAdmins()).
 * - reps: only the approved representatives of THAT madrasah —
 *   a rep never sees another madrasah's events.
 * - decided events go to the single user who filed the request.
 *
 * In-app notifications are cheap DB inserts and run synchronously.
 * All mail goes through queued Mailables (ShouldQueue) — the
 * request never waits on SMTP, and live sending needs MAIL_*
 * env values from the chosen external provider (Brevo/Resend)
 * at deploy time.
 */
class Notify
{
    /** All admin users. */
    public static function admins(): EloquentCollection
    {
        return User::where('is_admin', true)->get();
    }

    /** Send an in-app notification to every admin (no-op when there is none). */
    public static function toAdmins(MadrasaKhojNotification $notification): void
    {
        $admins = self::admins();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, $notification);
        }
    }

    /**
     * Approved representatives of one madrasah. Returns the users
     * notified (empty collection when the madrasah has no reps).
     */
    public static function toReps(Madrasah $madrasah, MadrasaKhojNotification $notification): EloquentCollection
    {
        $users = User::whereIn(
            'id',
            $madrasah->approvedRepresentatives()->select('user_id')
        )->get();

        if ($users->isNotEmpty()) {
            Notification::send($users, $notification);
        }

        return $users;
    }

    /** Queue a mail to every admin (no-op when there is none). */
    public static function mailAdmins(mixed $mailable): void
    {
        $admins = self::admins();
        if ($admins->isNotEmpty()) {
            Mail::to($admins->pluck('email')->all())->queue($mailable);
        }
    }

    // --- Events: admin is notified ---

    public static function newSubmission(Submission $submission): void
    {
        $name = $submission->name_bn ?? $submission->name;

        self::toAdmins(new MadrasaKhojNotification(
            'submission.new',
            __('notifications.submission_new.title', ['name' => $name]),
            __('notifications.submission_new.body', ['name' => $name]),
            route('admin.dashboard'),
        ));
        self::mailAdmins(new NewSubmissionMail($submission));
    }

    public static function newClaim(Submission $claim): void
    {
        $madrasah = $claim->madrasah;
        $name = $madrasah?->displayName() ?? ($claim->name_bn ?? $claim->name);

        self::toAdmins(new MadrasaKhojNotification(
            'claim.new',
            __('notifications.claim_new.title', ['name' => $name]),
            __('notifications.claim_new.body', [
                'name' => $name,
                'claimant' => $claim->claimant_name,
                'relation' => $claim->relation,
            ]),
            route('admin.dashboard'),
            $madrasah?->id,
        ));
    }

    public static function newReview(Review $review): void
    {
        $madrasah = $review->madrasah;
        $name = $madrasah?->displayName() ?? '—';

        $notification = new MadrasaKhojNotification(
            'review.new',
            __('notifications.review_new.title', ['name' => $name]),
            __('notifications.review_new.body', [
                'name' => $name,
                'reviewer' => $review->name,
                'rating' => $review->rating,
            ]),
            route('admin.dashboard'),
            $madrasah?->id,
        );
        self::toAdmins($notification);

        if ($madrasah) {
            self::toReps($madrasah, new MadrasaKhojNotification(
                'review.new',
                __('notifications.review_new.title', ['name' => $name]),
                __('notifications.review_new.body', [
                    'name' => $name,
                    'reviewer' => $review->name,
                    'rating' => $review->rating,
                ]),
                route('rep.dashboard', ['madrasah' => $madrasah->id]),
                $madrasah->id,
            ));
        }
    }

    public static function newJobApplication(JobApplication $application): void
    {
        $job = $application->job;
        $madrasah = $job?->madrasah;
        $title = $job?->title ?? '—';
        $name = $madrasah?->displayName() ?? '—';

        self::toAdmins(new MadrasaKhojNotification(
            'job_application.new',
            __('notifications.job_application_new.title', ['title' => $title]),
            __('notifications.job_application_new.body', [
                'title' => $title,
                'applicant' => $application->name,
                'madrasah' => $name,
            ]),
            route('admin.dashboard'),
            $madrasah?->id,
        ));
        self::mailAdmins(new JobApplicationMail($application));

        if ($madrasah) {
            $reps = self::toReps($madrasah, new MadrasaKhojNotification(
                'job_application.new',
                __('notifications.job_application_new.title', ['title' => $title]),
                __('notifications.job_application_new.body', [
                    'title' => $title,
                    'applicant' => $application->name,
                    'madrasah' => $name,
                ]),
                route('rep.dashboard', ['madrasah' => $madrasah->id]),
                $madrasah->id,
            ));

            if ($reps->isNotEmpty()) {
                Mail::to($reps->pluck('email')->all())->queue(new JobApplicationMail($application));
            }
        }
    }

    /** A rep filed a job for their madrasah — admins review it. */
    public static function newJob(Job $job): void
    {
        $madrasah = $job->madrasah;
        $name = $madrasah?->displayName() ?? '—';

        self::toAdmins(new MadrasaKhojNotification(
            'job.new',
            __('notifications.job_new.title', ['title' => $job->title]),
            __('notifications.job_new.body', [
                'title' => $job->title,
                'madrasah' => $name,
            ]),
            route('admin.dashboard'),
            $madrasah?->id,
        ));
        self::mailAdmins(new JobMail($job));
    }

    public static function newPremiumRequest(PremiumRequest $premiumRequest): void
    {
        $madrasah = $premiumRequest->madrasah;
        $name = $madrasah?->displayName() ?? '—';

        self::toAdmins(new MadrasaKhojNotification(
            'premium_request.new',
            __('notifications.premium_request_new.title', ['name' => $name]),
            __('notifications.premium_request_new.body', [
                'name' => $name,
                'plan' => $premiumRequest->plan?->name ?? '—',
                'method' => $premiumRequest->payment_method
                    ? (PremiumRequest::PAYMENT_METHODS[$premiumRequest->payment_method] ?? $premiumRequest->payment_method)
                    : '—',
                'trx' => $premiumRequest->trx_id ?? '—',
            ]),
            route('admin.premium-requests.index'),
            $madrasah?->id,
        ));
        self::mailAdmins(new PremiumRequestMail($premiumRequest));
    }

    public static function newUpdateRequest(MadrasahUpdateRequest $updateRequest): void
    {
        $madrasah = $updateRequest->madrasah;
        $name = $madrasah?->displayName() ?? '—';

        self::toAdmins(new MadrasaKhojNotification(
            'update_request.new',
            __('notifications.update_request_new.title', ['name' => $name]),
            __('notifications.update_request_new.body', [
                'name' => $name,
                'fields' => collect(array_keys($updateRequest->changes ?? []))
                    ->map(fn ($f) => UpdateRequestFields::label($f))
                    ->implode(', '),
            ]),
            route('admin.update-requests.index'),
            $madrasah?->id,
        ));
    }

    public static function newCoverRequest(Madrasah $madrasah, string $kind = 'cover'): void
    {
        $name = $madrasah->displayName();
        $key = $kind === 'logo' ? 'logo_request_new' : 'cover_request_new';

        self::toAdmins(new MadrasaKhojNotification(
            $kind === 'logo' ? 'logo_request.new' : 'cover_request.new',
            __('notifications.'.$key.'.title', ['name' => $name]),
            __('notifications.'.$key.'.body', ['name' => $name]),
            route('admin.cover-requests.index'),
            $madrasah->id,
        ));
    }

    public static function newVerificationRequest(VerificationRequest $verificationRequest): void
    {
        $madrasah = $verificationRequest->madrasah;
        $name = $madrasah?->displayName() ?? '—';

        self::toAdmins(new MadrasaKhojNotification(
            'verification_request.new',
            __('notifications.verification_request_new.title', ['name' => $name]),
            __('notifications.verification_request_new.body', ['name' => $name]),
            route('admin.verification.index'),
            $madrasah?->id,
        ));
    }

    // --- Events: the filing rep is notified of the decision ---

    public static function updateRequestDecided(MadrasahUpdateRequest $updateRequest): void
    {
        $user = $updateRequest->user;
        $madrasah = $updateRequest->madrasah;
        if (! $user || ! $madrasah) {
            return;
        }

        $approved = $updateRequest->status === 'approved';
        $name = $madrasah->displayName();

        $user->notify(new MadrasaKhojNotification(
            'update_request.decided',
            __($approved
                ? 'notifications.update_request_decided.title_approved'
                : 'notifications.update_request_decided.title_rejected', ['name' => $name]),
            __($approved
                ? 'notifications.update_request_decided.body_approved'
                : 'notifications.update_request_decided.body_rejected', [
                'name' => $name,
                'notes' => $updateRequest->admin_notes
                    ? ' (' . $updateRequest->admin_notes . ')'
                    : '',
            ]),
            route('rep.update-requests.index', $madrasah),
            $madrasah->id,
        ));

        Mail::to($user)->queue(new UpdateRequestDecisionMail($updateRequest));
    }

    /** A job was approved (published) or rejected — the madrasah's reps hear it. */
    public static function jobDecided(Job $job): void
    {
        $madrasah = $job->madrasah;
        if (! $madrasah) {
            return;
        }

        $approved = $job->status === 'approved';
        $name = $madrasah->displayName();

        $reps = self::toReps($madrasah, new MadrasaKhojNotification(
            'job.decided',
            __($approved
                ? 'notifications.job_decided.title_approved'
                : 'notifications.job_decided.title_rejected', ['title' => $job->title]),
            __($approved
                ? 'notifications.job_decided.body_approved'
                : 'notifications.job_decided.body_rejected', [
                'title' => $job->title,
                'madrasah' => $name,
                'notes' => $job->admin_notes
                    ? ' (' . $job->admin_notes . ')'
                    : '',
            ]),
            // A rejected job lands on the rep's own jobs list, where
            // the rejection reason is shown next to the badge.
            $approved ? route('jobs.show', $job->id) : route('rep.jobs.index', $madrasah),
            $madrasah->id,
        ));

        if ($reps->isNotEmpty()) {
            Mail::to($reps->pluck('email')->all())->queue(new JobDecisionMail($job));
        }
    }

    public static function premiumRequestDecided(PremiumRequest $premiumRequest): void
    {
        $user = $premiumRequest->user;
        $madrasah = $premiumRequest->madrasah;
        // Admin-created requests need no decision notice — the admin
        // decided it themselves.
        if (! $user || ! $madrasah || $user->is_admin) {
            return;
        }

        $approved = $premiumRequest->status === 'approved';
        $name = $madrasah->displayName();

        $user->notify(new MadrasaKhojNotification(
            'premium_request.decided',
            __($approved
                ? 'notifications.premium_request_decided.title_approved'
                : 'notifications.premium_request_decided.title_rejected', ['name' => $name]),
            __($approved
                ? 'notifications.premium_request_decided.body_approved'
                : 'notifications.premium_request_decided.body_rejected', [
                'name' => $name,
                'plan' => $premiumRequest->plan?->name ?? '—',
                'price' => number_format($premiumRequest->price_bdt ?? 0),
                'expires' => $premiumRequest->expires_at?->format('d/m/Y') ?? '—',
                'notes' => $premiumRequest->admin_notes
                    ? ' (' . $premiumRequest->admin_notes . ')'
                    : '',
            ]),
            route('rep.premium-requests.index', $madrasah),
            $madrasah->id,
        ));

        Mail::to($user)->queue(new PremiumDecisionMail($premiumRequest));
    }

    /** A notice was published or rejected — the madrasah's reps hear it. */
    public static function noticeDecided(\App\Models\Notice $notice): void
    {
        $madrasah = $notice->madrasah;
        // A general (madrasah-less) notice has no reps to notify.
        if (! $madrasah) {
            return;
        }

        $approved = $notice->status === 'published';
        $name = $madrasah->displayName();

        $reps = self::toReps($madrasah, new MadrasaKhojNotification(
            'notice.decided',
            __($approved
                ? 'notifications.notice_decided.title_approved'
                : 'notifications.notice_decided.title_rejected', ['title' => $notice->title]),
            __($approved
                ? 'notifications.notice_decided.body_approved'
                : 'notifications.notice_decided.body_rejected', [
                'title' => $notice->title,
                'madrasah' => $name,
                'notes' => $notice->admin_notes
                    ? ' (' . $notice->admin_notes . ')'
                    : '',
            ]),
            // A rejected notice lands on its detail page, where the
            // rejection reason is shown; a published one lands on
            // the public notice board.
            $approved ? route('notices.index') : route('rep.notices.show', [$madrasah, $notice]),
            $madrasah->id,
        ));

        if ($reps->isNotEmpty()) {
            Mail::to($reps->pluck('email')->all())->queue(new NoticeDecisionMail($notice));
        }
    }

    // --- Premium expiry warning (admins + reps) ---

    public static function premiumExpiring(PremiumRequest $premiumRequest): void
    {
        $madrasah = $premiumRequest->madrasah;
        if (! $madrasah) {
            return;
        }

        $days = max(0, (int) now()->diffInDays($premiumRequest->expires_at, false));
        $name = $madrasah->displayName();

        $body = __('notifications.premium_expiring.body', [
            'name' => $name,
            'plan' => $premiumRequest->plan?->name ?? '—',
            'expires' => $premiumRequest->expires_at?->format('d/m/Y') ?? '—',
            'days' => $days,
        ]);

        self::toAdmins(new MadrasaKhojNotification(
            'premium.expiring',
            __('notifications.premium_expiring.title', ['name' => $name]),
            $body,
            route('admin.premium-requests.index'),
            $madrasah->id,
        ));

        $reps = self::toReps($madrasah, new MadrasaKhojNotification(
            'premium.expiring',
            __('notifications.premium_expiring.title', ['name' => $name]),
            $body,
            route('rep.premium-requests.create', $madrasah),
            $madrasah->id,
        ));

        if ($reps->isNotEmpty()) {
            Mail::to($reps->pluck('email')->all())->queue(new PremiumExpiryWarningMail($premiumRequest));
        }
    }

    // --- Submission / claim / verification / cover decisions ---

    /**
     * A submission (new madrasah, representative registration, or
     * profile claim) was approved or rejected — the person who
     * filed it hears the decision by email, and in-app when they
     * have an account. Recipient: claims go to the claimant
     * email, account submissions to the account email, guest
     * /joma submissions to the contact email on the form.
     */
    public static function submissionDecided(Submission $submission, ?Madrasah $madrasah = null): void
    {
        $approved = $submission->status === 'approved';
        $kind = $submission->kind === 'claim' ? 'claim' : 'new';
        $status = $approved ? 'approved' : 'rejected';
        $name = $madrasah?->displayName()
            ?? $submission->madrasah?->displayName()
            ?? $submission->name_bn
            ?? $submission->name
            ?? '—';

        $submitter = $submission->submitter;
        if ($submitter) {
            $submitter->notify(new MadrasaKhojNotification(
                'submission.decided',
                __("notifications.submission_decided.title_{$status}_{$kind}", ['name' => $name]),
                __("notifications.submission_decided.body_{$status}_{$kind}", [
                    'name' => $name,
                    'notes' => $submission->admin_notes
                        ? ' (' . $submission->admin_notes . ')'
                        : '',
                ]),
                $approved && $madrasah ? route('rep.dashboard') : route('home'),
                $madrasah?->id,
            ));
        }

        $email = $submission->kind === 'claim'
            ? ($submission->claimant_email ?: $submitter?->email)
            : ($submitter?->email ?: $submission->email);

        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Mail::to($email)->queue(new SubmissionDecisionMail($submission, $madrasah));
        }
    }

    /** A verification request was approved or rejected — the requesting rep hears it. */
    public static function verificationRequestDecided(VerificationRequest $verificationRequest): void
    {
        $user = $verificationRequest->user;
        $madrasah = $verificationRequest->madrasah;
        if (! $user || ! $madrasah) {
            return;
        }

        $approved = $verificationRequest->status === 'approved';
        $name = $madrasah->displayName();

        $user->notify(new MadrasaKhojNotification(
            'verification.decided',
            __($approved
                ? 'notifications.verification_decided.title_approved'
                : 'notifications.verification_decided.title_rejected', ['name' => $name]),
            __($approved
                ? 'notifications.verification_decided.body_approved'
                : 'notifications.verification_decided.body_rejected', [
                'name' => $name,
                'notes' => $verificationRequest->notes
                    ? ' (' . $verificationRequest->notes . ')'
                    : '',
            ]),
            route('rep.dashboard'),
            $madrasah->id,
        ));

        Mail::to($user)->queue(new VerificationDecisionMail($verificationRequest));
    }

    /** A cover/logo request was approved or rejected — the filing rep hears it. */
    public static function coverRequestDecided(CoverRequest $coverRequest): void
    {
        $user = $coverRequest->user;
        $madrasah = $coverRequest->madrasah;
        if (! $user || ! $madrasah) {
            return;
        }

        $approved = $coverRequest->status === 'approved';
        $kind = $coverRequest->kind === 'logo' ? 'logo' : 'cover';
        $status = $approved ? 'approved' : 'rejected';
        $name = $madrasah->displayName();

        $user->notify(new MadrasaKhojNotification(
            'cover.decided',
            __("notifications.cover_decided.title_{$status}_{$kind}", ['name' => $name]),
            __("notifications.cover_decided.body_{$status}_{$kind}", [
                'name' => $name,
                'notes' => $coverRequest->admin_notes
                    ? ' (' . $coverRequest->admin_notes . ')'
                    : '',
            ]),
            route('rep.dashboard'),
            $madrasah->id,
        ));

        Mail::to($user)->queue(new CoverDecisionMail($coverRequest));
    }

    // --- Representative ↔ admin chat (one thread per madrasah) ---

    /**
     * A new chat message notifies the OTHER side only: a rep's
     * message goes to all admins, an admin's reply goes to the
     * madrasah's approved reps. The notification URL points at
     * the recipient's own thread page; the mail carries the
     * message text and the same link.
     */
    public static function chatMessage(Message $message): void
    {
        $madrasah = $message->madrasah;
        if (! $madrasah) {
            return;
        }

        $name = $madrasah->displayName();
        $sender = $message->sender?->name ?? '—';

        if ($message->isFromAdmin()) {
            $reps = self::toReps($madrasah, new MadrasaKhojNotification(
                'chat_message.new',
                __('notifications.chat_message_new.title', ['name' => $name]),
                __('notifications.chat_message_new.body', ['name' => $name, 'sender' => $sender]),
                route('rep.chat.show', $madrasah),
                $madrasah->id,
            ));

            if ($reps->isNotEmpty()) {
                Mail::to($reps->pluck('email')->all())->queue(new ChatMessageMail($message));
            }

            return;
        }

        self::toAdmins(new MadrasaKhojNotification(
            'chat_message.new',
            __('notifications.chat_message_new.title', ['name' => $name]),
            __('notifications.chat_message_new.body', ['name' => $name, 'sender' => $sender]),
            route('admin.chat.show', $madrasah),
            $madrasah->id,
        ));
        self::mailAdmins(new ChatMessageMail($message));
    }
}
