@extends('layouts.app')

@section('title', __('ui.admin.backup') . ' — ' . __('ui.nav.admin'))
@section('content')
<h1 class="text-2xl font-bold text-emerald-950">{{ __('ui.admin.backups_title') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.admin.backups_intro') }}</p>
<p class="mt-2"><a href="{{ route('admin.dashboard') }}" class="font-semibold text-emerald-800 underline">{{ __('ui.common.back_to_dashboard') }}</a></p>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-100">
    <h2 class="font-bold text-emerald-950">{{ __('ui.admin.backup_now') }}</h2>
    <form action="{{ route('admin.backups.create') }}" method="POST" class="mt-2">
        @csrf
        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-bold text-white">{{ __('ui.admin.create_backup') }}</button>
    </form>
</section>

<section class="mt-8">
    <h2 class="text-lg font-bold text-emerald-950">{{ __('ui.admin.backup_list') }} ({{ \App\Support\Numbers::count(count($backups)) }})</h2>
    @if(empty($backups))
        <p class="mt-2 text-sm text-stone-500">{{ __('ui.admin.no_backups') }}</p>
    @else
        <ul class="mt-2 space-y-2">
            @foreach($backups as $b)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-4 py-2 shadow-sm ring-1 ring-stone-100">
                    <span class="font-semibold">{{ $b['name'] }}</span>
                    <span class="text-sm text-stone-500">{{ \App\Support\Numbers::format(number_format($b['size'])) }} {{ __('ui.admin.bytes') }} · {{ date('d/m/Y H:i', $b['modified_at']) }}</span>
                    <a href="{{ route('admin.backups.download', $b['name']) }}" class="rounded-lg bg-emerald-700 px-3 py-1 text-sm font-bold text-white">{{ __('ui.common.download') }}</a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="mt-8 rounded-xl bg-red-50 p-4 ring-1 ring-red-100">
    <h2 class="font-bold text-red-900">{{ __('ui.admin.restore_title') }}</h2>
    <p class="mt-1 text-sm text-red-800">{{ __('ui.admin.restore_warning') }}</p>
    <form action="{{ route('admin.backups.restore') }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-3">
        @csrf
        <div>
            <label for="backup" class="block text-sm font-bold text-stone-700">{{ __('ui.admin.backup_file') }}</label>
            <input type="file" id="backup" name="backup" accept=".sql" required class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2">
            @error('backup')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-start gap-2 text-sm font-semibold text-red-900">
            <input type="checkbox" name="confirm" value="1" required class="mt-1">
            <span>{{ __('ui.admin.restore_confirm') }}</span>
        </label>
        @error('confirm')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 font-bold text-white">{{ __('ui.admin.restore_btn') }}</button>
    </form>
    <p class="mt-3 text-xs text-stone-500">{{ __('ui.admin.restore_cli_hint') }} <code class="rounded bg-stone-100 px-1">php artisan madrasakhoj:restore &lt;filename&gt;</code></p>
</section>
@endsection
