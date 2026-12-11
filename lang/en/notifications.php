<?php

/**
 * In-app notification texts (title/body per event kind) + queued
 * email subjects/lines. English mirror of lang/bn/notifications.php.
 */
return [
    'submission_new' => [
        'title' => 'New madrasah submitted: :name',
        'body' => ':name — new madrasah details were submitted and are waiting for admin review.',
    ],
    'claim_new' => [
        'title' => 'Profile claim: :name',
        'body' => ':claimant (:relation) has claimed the ":name" profile as their own.',
    ],
    'review_new' => [
        'title' => 'New review: :name',
        'body' => ':reviewer gave ":name" a :rating/5 rating — waiting for approval.',
    ],
    'job_application_new' => [
        'title' => 'Job application: :title',
        'body' => ':applicant applied for ":title" (:madrasah).',
    ],
    'job_new' => [
        'title' => 'New job posting: :title',
        'body' => ':madrasah — a job posting for ":title" was submitted and is waiting for approval.',
    ],
    'job_decided' => [
        'title_approved' => 'Job posting published: :title',
        'title_rejected' => 'Job posting rejected: :title',
        'body_approved' => ':madrasah — the job posting for ":title" was approved and is now on the jobs page.',
        'body_rejected' => ':madrasah — the job posting for ":title" was rejected. :notes',
    ],
    'notice_decided' => [
        'title_approved' => 'Notice published: :title',
        'title_rejected' => 'Notice rejected: :title',
        'body_approved' => ':madrasah — the notice ":title" was published and is now on the notice board.',
        'body_rejected' => ':madrasah — the notice ":title" was rejected. :notes',
    ],
    'premium_request_new' => [
        'title' => 'Premium request: :name',
        'body' => ':name — a :plan premium request was submitted (:method, TrxID: :trx). Verify the payment before approving.',
    ],
    'update_request_new' => [
        'title' => 'Profile update request: :name',
        'body' => ':name — a representative asked to change profile details (:fields).',
    ],
    'cover_request_new' => [
        'title' => 'Cover photo request: :name',
        'body' => ':name — a representative uploaded a new cover photo, waiting for approval.',
    ],
    'logo_request_new' => [
        'title' => 'Logo request: :name',
        'body' => ':name — a representative uploaded a new logo, waiting for approval.',
    ],
    'verification_request_new' => [
        'title' => 'Verification request: :name',
        'body' => ':name — a representative asked for this madrasah to be verified.',
    ],
    'update_request_decided' => [
        'title_approved' => 'Update request approved: :name',
        'title_rejected' => 'Update request rejected: :name',
        'body_approved' => ':name — your profile update request was approved and the changes were applied to the profile.',
        'body_rejected' => ':name — your profile update request was rejected. :notes',
    ],
    'premium_request_decided' => [
        'title_approved' => 'Premium approved: :name',
        'title_rejected' => 'Premium request rejected: :name',
        'body_approved' => ':name — the :plan premium was approved (:price BDT, valid until :expires).',
        'body_rejected' => ':name — the :plan premium request was rejected. :notes',
    ],
    'premium_expiring' => [
        'title' => 'Premium expiring soon: :name',
        'body' => ':name — the :plan premium expires on :expires (:days days left). Contact the admin to renew.',
    ],
    'chat_message_new' => [
        'title' => 'New message: :name',
        'body' => ':sender sent a new message about ":name" madrasah.',
    ],

    'mail' => [
        'submission_subject' => 'New madrasah submitted: :name — MadrasaKhoj',
        'submission_line' => 'New madrasah details were submitted for :name. Review them in the admin dashboard and approve or reject.',
        'premium_request_subject' => 'Premium request: :name — MadrasaKhoj',
        'premium_request_line' => ':name — a :plan premium request was submitted. Payment method: :method, TrxID: :trx. Verify the payment in the admin dashboard before approving.',
        'job_application_subject' => 'Job application: :title — MadrasaKhoj',
        'job_application_line' => ':applicant applied for ":title" (:madrasah). Phone: :phone.',
        'job_created_subject' => 'New job posting: :title — MadrasaKhoj',
        'job_created_line' => ':madrasah — a job posting for ":title" was submitted. Review it in the admin dashboard to approve or reject it.',
        'job_decided_subject_approved' => 'Job posting published: :title — MadrasaKhoj',
        'job_decided_subject_rejected' => 'Job posting rejected: :title — MadrasaKhoj',
        'job_decided_line_approved' => ':madrasah — the job posting for ":title" was approved and is now on the jobs page.',
        'job_decided_line_rejected' => ':madrasah — the job posting for ":title" was rejected.',
        'notice_decided_subject_approved' => 'Notice published: :title — MadrasaKhoj',
        'notice_decided_subject_rejected' => 'Notice rejected: :title — MadrasaKhoj',
        'notice_decided_line_approved' => ':madrasah — the notice ":title" was published and is now on the notice board.',
        'notice_decided_line_rejected' => ':madrasah — the notice ":title" was rejected.',
        'update_request_decided_subject_approved' => 'Update request approved: :name — MadrasaKhoj',
        'update_request_decided_subject_rejected' => 'Update request rejected: :name — MadrasaKhoj',
        'update_request_decided_line_approved' => ':name — your profile update request was approved and the changes were applied to the profile.',
        'update_request_decided_line_rejected' => ':name — your profile update request was rejected.',
        'premium_decided_subject_approved' => 'Premium approved: :name — MadrasaKhoj',
        'premium_decided_subject_rejected' => 'Premium request rejected: :name — MadrasaKhoj',
        'premium_decided_line_approved' => ':name — the :plan premium was approved (:price BDT, valid until :expires).',
        'premium_decided_line_rejected' => ':name — the :plan premium request was rejected.',
        'premium_expiry_subject' => 'Premium expiring soon: :name — MadrasaKhoj',
        'premium_expiry_line' => ':name — the :plan premium expires on :expires (:days days left). After expiry the premium badge is hidden — contact the admin to renew.',
        'chat_message_subject' => 'New message: :name — MadrasaKhoj',
        'chat_message_line' => ':sender (:name) wrote:',
        'greeting' => 'Assalamu alaikum,',
        'action' => 'Open the dashboard',
        'footer' => 'This mail was sent automatically by MadrasaKhoj (madrasakhoj.com). Please do not reply.',
    ],
];
