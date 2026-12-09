@extends('layouts.app')

@section('title', __('ui.admin.activity_log') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.activity_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.activity_intro') }}</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

<section class="mt-8">
    @if($logs->isEmpty())
        <p class="text-sm text-stone-500">{{ __('ui.admin.no_activity_yet') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($logs as $log)
                <li class="rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <p class="font-semibold text-emerald-900">{{ \Illuminate\Support\Facades\Lang::has('ui.activity.'.$log->action) ? __('ui.activity.'.$log->action) : $log->action }}</p>
                    @if($log->description)<p class="text-sm text-stone-600">{{ $log->description }}</p>@endif
                    <p class="mt-1 text-xs text-stone-400">{{ $log->user?->name ?? __('ui.common.system') }} · {{ $log->created_at->format('d/m/Y H:i') }}{{ $log->ip ? ' · '.$log->ip : '' }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
</section>
@endsection
