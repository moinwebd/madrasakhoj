@extends('layouts.app')

@section('title', __('ui.notifications.title') . ' — ' . __('ui.site_name'))

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.notifications.title') }}</h1>
        @if($notifications->whereNull('read_at')->isNotEmpty())
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="btn-primary btn-sm">{{ __('ui.notifications.mark_all_read') }}</button>
            </form>
        @endif
    </div>

    @if($notifications->isEmpty())
        <p class="card p-6 text-stone-500">{{ __('ui.notifications.empty') }}</p>
    @else
        <ul class="space-y-3">
            @foreach($notifications as $notification)
                <li>
                    <a href="{{ route('notifications.show', $notification) }}" class="card block p-4 transition hover:ring-emerald-700/40 {{ $notification->read_at ? '' : 'bg-amber-50 font-semibold' }}">
                        <span class="flex items-start justify-between gap-3">
                            <span>
                                <span class="block text-emerald-950">{{ $notification->data['title'] ?? '' }}</span>
                                <span class="mt-1 block text-sm font-normal text-stone-600">{{ $notification->data['body'] ?? '' }}</span>
                            </span>
                            <span class="shrink-0 text-right text-xs font-normal text-stone-400">
                                {{ $notification->created_at->diffForHumans() }}
                                @if(! $notification->read_at)
                                    <span class="mt-1 block rounded-full bg-amber-400 px-2 py-0.5 font-semibold text-emerald-950">{{ __('ui.notifications.unread') }}</span>
                                @endif
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
@endsection
