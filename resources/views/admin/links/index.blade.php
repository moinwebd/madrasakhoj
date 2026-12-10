@extends('layouts.admin')

@section('title', __('ui.admin.links_title') . ' — ' . __('ui.nav.admin'))
@section('admin_heading', __('ui.admin.links_title'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.admin.links_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.links_intro') }}</p>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.links_cli') }} <code class="rounded bg-stone-100 px-1">php artisan madrasakhoj:check-links</code></p>
<p class="mt-1 text-sm text-stone-500">
    {{ __('ui.admin.links_ok') }}: {{ \App\Support\Numbers::count($okCount) }}
    @if($lastChecked) · {{ __('ui.admin.links_last_checked') }}: {{ \Carbon\Carbon::parse($lastChecked)->format('d/m/Y H:i') }} @endif
</p>

<section class="mt-6">
    @if($broken->isEmpty())
        @include('admin.partials.empty-state', ['text' => __('ui.admin.no_broken_links')])
    @else
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ui.admin.col_name') }}</th>
                        <th scope="col">{{ __('ui.common.status') }}</th>
                        <th scope="col" class="hidden md:table-cell">{{ __('ui.profile.website') }}</th>
                        <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.checked_at') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($broken as $check)
                        <tr>
                            <td>
                                <a href="{{ route('admin.madrasahs.show', $check->madrasah) }}" class="font-semibold text-emerald-900 hover:underline">{{ $check->madrasah->displayName() }}</a>
                                <span class="mt-0.5 block text-xs break-all text-stone-500 md:hidden">{{ $check->url }}</span>
                            </td>
                            <td>
                                <span class="badge-rejected">{{ $check->statusLabel() }}</span>
                                @if($check->http_status)<span class="ml-1 text-xs text-stone-500">HTTP {{ $check->http_status }}</span>@endif
                                @if($check->error)<span class="mt-0.5 block text-xs text-stone-500">{{ $check->error }}</span>@endif
                            </td>
                            <td class="hidden max-w-64 truncate text-stone-600 md:table-cell">{{ $check->url }}</td>
                            <td class="hidden text-stone-500 lg:table-cell">{{ $check->checked_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
