{{--
    Update requests list for the rep's own madrasah, with the
    decision on each request. A rejected request shows the admin's
    reason, so the rep can fix the details and send again.
--}}
@extends('layouts.representative')

@section('title', __('ui.rep.update_requests_heading') . ' — ' . __('ui.site_name'))
@section('rep_title', __('ui.rep.update_requests_heading'))
@section('rep_subtitle', __('ui.rep.update_requests_intro'))

@section('rep_content')
<div class="mb-4">
    <a href="{{ route('rep.update-requests.create', $madrasah) }}" class="btn-primary btn-sm">{{ __('ui.rep.request_update') }}</a>
</div>

@if($requests->isEmpty())
    <p class="card p-4 text-sm text-stone-500">{{ __('ui.rep.no_update_requests') }}</p>
@else
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('ui.rep.update_requests_col_fields') }}</th>
                    <th scope="col">{{ __('ui.rep.update_requests_col_status') }}</th>
                    <th scope="col" class="hidden md:table-cell">{{ __('ui.rep.update_requests_col_date') }}</th>
                    <th scope="col">{{ __('ui.rep.update_requests_col_decision') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($requests as $updateRequest)
                    <tr>
                        <td><span class="font-semibold text-emerald-900">{{ collect(array_keys($updateRequest->changes ?? []))->map(fn ($f) => $labels[$f] ?? $f)->implode(', ') }}</span></td>
                        <td>
                            @if($updateRequest->status === 'approved')
                                <span class="badge-approved">{{ __('ui.status.approved') }}</span>
                            @elseif($updateRequest->status === 'rejected')
                                <span class="badge-rejected">{{ __('ui.status.rejected') }}</span>
                            @else
                                <span class="badge-pending">{{ __('ui.status.pending') }}</span>
                            @endif
                        </td>
                        <td class="hidden text-stone-500 md:table-cell">{{ $updateRequest->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($updateRequest->status === 'rejected' && $updateRequest->admin_notes)
                                <p class="text-sm text-stone-700"><span class="font-semibold">{{ __('ui.rep.rejected_reason') }}:</span> {{ $updateRequest->admin_notes }}</p>
                            @else
                                <span class="text-sm text-stone-500">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
@endif
@endsection
