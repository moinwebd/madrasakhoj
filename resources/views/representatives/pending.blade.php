@extends('layouts.app')

@section('title', __('ui.rep.pending_title'))

@section('content')
<section class="card mx-auto max-w-2xl p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.rep.pending_heading') }}</h1>

    @if(session('success'))
        <p class="flash-success mt-4" role="status">{{ session('success') }}</p>
    @endif

    @if(! $submission)
        <p class="mt-3 leading-relaxed">{{ __('ui.rep.pending_none') }}</p>
        <p class="mt-4"><a href="{{ route('submissions.create') }}" class="btn-primary">{{ __('ui.rep.pending_submit') }}</a></p>
    @elseif($submission->status === 'pending')
        <p class="mt-3"><span class="badge-pending">{{ __('ui.status.pending') }}</span></p>
        <p class="mt-3 leading-relaxed">{{ __('ui.rep.pending_text', ['name' => $submission->name_bn ?? $submission->name]) }}</p>
        <dl class="mt-4 space-y-1 text-sm">
            <div class="flex gap-2"><dt class="font-semibold">{{ __('ui.rep.pending_submitted_on') }}</dt><dd>{{ $submission->created_at->format('d/m/Y') }}</dd></div>
            <div class="flex gap-2"><dt class="font-semibold">{{ __('ui.rep.pending_type') }}</dt><dd>{{ __('ui.types.'.$submission->type) }}</dd></div>
            <div class="flex gap-2"><dt class="font-semibold">{{ __('ui.rep.pending_district') }}</dt><dd>{{ $submission->district?->displayName() ?? '—' }}</dd></div>
        </dl>
    @elseif($submission->status === 'rejected')
        <p class="mt-3"><span class="badge-rejected">{{ __('ui.status.rejected') }}</span></p>
        <p class="mt-3 leading-relaxed">{{ __('ui.rep.rejected_text', ['name' => $submission->name_bn ?? $submission->name]) }}</p>
        @if($submission->admin_notes)
            <p class="mt-3 rounded-xl bg-stone-50 p-4 text-sm ring-1 ring-line"><span class="font-semibold">{{ __('ui.rep.rejected_reason') }}</span> {{ $submission->admin_notes }}</p>
        @endif
        <p class="mt-4"><a href="{{ route('submissions.create') }}" class="btn-primary">{{ __('ui.rep.pending_submit_again') }}</a></p>
    @else
        <p class="mt-3 leading-relaxed">{{ __('ui.rep.approved_text') }}</p>
        <p class="mt-4"><a href="{{ route('rep.dashboard') }}" class="btn-primary">{{ __('ui.rep.go_dashboard') }}</a></p>
    @endif

    <form action="{{ route('logout') }}" method="POST" class="mt-6">
        @csrf
        <button type="submit" class="link text-sm">{{ __('ui.nav.logout') }}</button>
    </form>
</section>
@endsection
