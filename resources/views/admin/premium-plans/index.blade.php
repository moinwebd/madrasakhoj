@extends('layouts.admin')

@section('title', __('ui.premium.admin_plans') . ' — ' . __('ui.site_name'))
@section('admin_heading', __('ui.premium.admin_plans'))
@section('content')
<h1 class="text-2xl font-semibold text-emerald-950">{{ __('ui.premium.admin_plans') }}</h1>
<p class="mt-1 text-sm text-stone-500">{{ __('ui.premium.plans_intro') }}</p>
<p class="mt-2 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-900">{{ __('ui.premium.placeholder_note') }}</p>

<div class="mt-4">
    <a href="{{ route('admin.premium-plans.create') }}" class="btn-primary btn-sm">{{ __('ui.premium.new_plan') }}</a>
    <a href="{{ route('admin.premium-requests.index') }}" class="ml-2 rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-800 ring-1 ring-emerald-300">{{ __('ui.premium.admin_requests') }}</a>
</div>

<div class="tbl-wrap mt-6">
    <table class="tbl">
        <thead>
            <tr class="border-b border-stone-100 text-stone-500">
                <th scope="col" class="px-4 py-3">{{ __('ui.premium.placement') }}</th>
                <th scope="col" class="px-4 py-3">{{ __('ui.premium.plan_name') }}</th>
                <th scope="col" class="px-4 py-3">{{ __('ui.premium.price') }}</th>
                <th scope="col" class="px-4 py-3">{{ __('ui.premium.duration') }}</th>
                <th scope="col" class="px-4 py-3">{{ __('ui.premium.max_slots') }}</th>
                <th scope="col" class="px-4 py-3">{{ __('ui.common.status') }}</th>
                <th scope="col" class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody>
            @foreach($plans as $plan)
                <tr class="border-b border-stone-50">
                    <td class="px-4 py-3 font-semibold">{{ $plan->placementLabel() }}</td>
                    <td class="px-4 py-3">{{ $plan->name }}</td>
                    <td class="px-4 py-3 font-bold">{{ $plan->priceLabel() }}</td>
                    <td class="px-4 py-3">{{ \App\Support\Numbers::format($plan->duration_days) }} {{ __('ui.premium.days') }}</td>
                    <td class="px-4 py-3">{{ \App\Support\Numbers::format($plan->max_slots) }}</td>
                    <td class="px-4 py-3">{{ $plan->is_active ? __('ui.common.active') : __('ui.common.inactive') }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.premium-plans.edit', $plan) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-emerald-800 hover:bg-emerald-50" aria-label="{{ __('ui.common.edit') }}" title="{{ __('ui.common.edit') }}">@include('partials.icon', ['name' => 'edit'])</a>
                        <form action="{{ route('admin.premium-plans.toggle', $plan) }}" method="POST" class="ml-2 inline">
                            @csrf
                            <button type="submit" class="font-semibold text-stone-600 underline">{{ $plan->is_active ? __('ui.common.deactivate') : __('ui.common.activate') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
