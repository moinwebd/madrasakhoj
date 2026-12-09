@extends('layouts.app')

@section('title', __('ui.notifications.title') . ' — ' . __('ui.site_name'))

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.notifications.title') }}</h1>
        @if($notifications->whereNull('read_at')->isNotEmpty())
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-800">{{ __('ui.notifications.mark_all_read') }}</button>
            </form>
        @endif
    </div>

    @if($notifications->isEmpty())
        <p class="rounded-lg bg-white p-6 text-stone-500 ring-1 ring-stone-200">{{ __('ui.notifications.empty') }}</p>
    @else
        <ul class="space-y-3">
            @foreach($notifications as $notification)
                <li>
                    <a href="{{ route('notifications.show', $notification) }}" class="block rounded-lg p-4 ring-1 {{ $notification->read_at ? 'bg-white ring-stone-200' : 'bg-amber-50 font-semibold ring-amber-200' }}">
                        <span class="flex items-start justify-between gap-3">
                            <span>
                                <span class="block text-emerald-950">{{ $notification->data['title'] ?? '' }}</span>
                                <span class="mt-1 block text-sm font-normal text-stone-600">{{ $notification->data['body'] ?? '' }}</span>
                            </span>
                            <span class="shrink-0 text-right text-xs font-normal text-stone-400">
                                {{ $notification->created_at->diffForHumans() }}
                                @if(! $notification->read_at)
                                    <span class="mt-1 block rounded-full bg-amber-400 px-2 py-0.5 font-bold text-emerald-950">{{ __('ui.notifications.unread') }}</span>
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
