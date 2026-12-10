@extends('layouts.admin')

@section('title', __('ui.admin.activity_log') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.activity_title'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.activity_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.activity_intro') }}</p>

<section class="card mt-6 p-5">
    @if($logs->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_activity_yet')])
    @else
        <ul class="timeline">
            @foreach($logs as $log)
                <li class="timeline-item">
                    <p class="text-sm font-semibold text-emerald-950">{{ \Illuminate\Support\Facades\Lang::has('ui.activity.'.$log->action) ? __('ui.activity.'.$log->action) : $log->action }}</p>
                    @if($log->description)<p class="text-sm text-stone-600">{{ $log->description }}</p>@endif
                    <p class="mt-0.5 text-xs text-stone-600">{{ $log->user?->name ?? __('ui.common.system') }} · {{ $log->created_at->format('d/m/Y H:i') }}{{ $log->ip ? ' · '.$log->ip : '' }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
</section>
@endsection
