@extends('layouts.admin')

@section('title', __('ui.admin.security_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.security_title'))
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.security_title') }}</h1>
        <p class="page-sub">{{ __('ui.admin.security_intro') }}</p>
    </div>
    <a href="{{ route('admin.profile.edit') }}" class="btn-outline btn-sm">{{ __('ui.admin.profile_change_password') }}</a>
</div>

@if($attempts->isEmpty())
    <div class="mt-6">
        @include('admin.partials.empty-state', ['text' => __('ui.admin.security_empty')])
    </div>
@else
    <div class="tbl-wrap mt-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.admin.security_time') }}</th>
                    <th scope="col">{{ __('ui.admin.security_account') }}</th>
                    <th scope="col">{{ __('ui.admin.security_result') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.security_ip') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attempts as $attempt)
                    <tr>
                        <td class="text-stone-500">{{ $attempt->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $attempt->user?->email ?? '—' }}</td>
                        <td>
                            @if($attempt->action === 'auth.login')
                                <span class="badge-approved">{{ __('ui.admin.security_success') }}</span>
                            @else
                                <span class="badge-rejected">{{ __('ui.admin.security_failed') }}</span>
                            @endif
                        </td>
                        <td class="hidden text-stone-500 md:table-cell">{{ $attempt->ip ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $attempts->links() }}</div>
@endif
@endsection
