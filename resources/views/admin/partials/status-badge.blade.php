{{--
    Status badge. $status: pending | approved | rejected | published | draft | review.
--}}
@php
    $map = [
        'pending' => ['badge-pending', __('ui.common.pending')],
        'approved' => ['badge-approved', __('ui.common.approved')],
        'rejected' => ['badge-rejected', __('ui.common.rejected')],
        'published' => ['badge-approved', __('ui.common.published')],
        'draft' => ['badge-review', __('ui.common.draft')],
        'review' => ['badge-review', __('ui.common.pending')],
    ];
    [$class, $label] = $map[$status] ?? ['badge-soft', $status];
@endphp
<span class="{{ $class }}">{{ $label }}</span>
