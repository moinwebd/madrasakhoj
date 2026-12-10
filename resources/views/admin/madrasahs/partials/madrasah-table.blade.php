{{--
    Admin madrasah table (shared by All Madrasahs + Approved Madrasahs).
    Columns: Logo, Name, Division, District, Upazila, Type, Submission
    date, Status, Actions. $showVerify adds verify/unverify buttons.
--}}
<div class="tbl-wrap">
    <table class="tbl">
        <thead>
            <tr>
                <th scope="col">{{ __('ui.admin.col_logo') }}</th>
                <th scope="col">{{ __('ui.admin.col_name') }}</th>
                <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_division') }}</th>
                <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_district') }}</th>
                <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_upazila') }}</th>
                <th scope="col" class="hidden md:table-cell">{{ __('ui.admin.col_type') }}</th>
                <th scope="col" class="hidden lg:table-cell">{{ __('ui.admin.col_submitted') }}</th>
                <th scope="col">{{ __('ui.admin.col_status') }}</th>
                <th scope="col">{{ __('ui.admin.col_actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($madrasahs as $m)
                <tr>
                    <td>
                        @if($m->logoImageUrl())
                            <img src="{{ $m->logoImageUrl() }}" alt="" width="40" height="40" class="h-10 w-10 rounded-lg bg-white object-contain ring-1 ring-line">
                        @else
                            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 ring-1 ring-line">
                                @include('partials.default-logo-icon', ['class' => 'h-8 w-8 text-emerald-800', 'name' => $m->displayName()])
                            </span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.madrasahs.show', $m) }}" class="font-semibold text-emerald-900 hover:underline">{{ $m->displayName() }}</a>
                        @if($m->name_bn && $m->name)<span class="block text-xs text-stone-500">{{ $m->name }}</span>@endif
                        <span class="mt-0.5 block text-xs text-stone-500 md:hidden">{{ $m->typeLabel() }} · {{ $m->district?->displayName() ?? '' }}</span>
                    </td>
                    <td class="hidden md:table-cell">{{ $m->division?->displayName() ?? '—' }}</td>
                    <td class="hidden md:table-cell">{{ $m->district?->displayName() ?? '—' }}</td>
                    <td class="hidden lg:table-cell">{{ $m->upazila?->displayName() ?? '—' }}</td>
                    <td class="hidden md:table-cell"><span class="badge-type">{{ $m->typeLabel() }}</span></td>
                    <td class="hidden text-stone-500 lg:table-cell">{{ $m->created_at->format('d/m/Y') }}</td>
                    <td>
                        @if($m->verified)
                            <span class="badge-verified">{{ __('ui.common.verified') }}</span>
                        @else
                            <span class="badge-pending">{{ __('ui.common.not_verified') }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.madrasahs.show', $m) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.admin.view') }}" title="{{ __('ui.admin.view') }}">@include('partials.icon', ['name' => 'eye'])</a>
                            <a href="{{ route('admin.madrasahs.edit', $m) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.common.edit') }}" title="{{ __('ui.common.edit') }}">@include('partials.icon', ['name' => 'edit'])</a>
                            @if($showVerify ?? false)
                                @if($m->verified)
                                    <form action="{{ route('admin.madrasahs.unverify', $m) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-sm font-semibold text-red-700 underline">{{ __('ui.common.unverify') }}</button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.madrasahs.verify', $m) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-sm font-semibold text-emerald-800 underline">{{ __('ui.common.verify') }}</button>
                                    </form>
                                @endif
                            @endif
                            <form action="{{ route('admin.madrasahs.destroy', $m) }}" method="POST" class="inline" data-confirm="{{ __('ui.admin.delete_confirm', ['name' => $m->displayName()]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-700 hover:bg-red-50" aria-label="{{ __('ui.common.delete') }}" title="{{ __('ui.common.delete') }}">@include('partials.icon', ['name' => 'delete'])</button>
                            </form>
                        </span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
