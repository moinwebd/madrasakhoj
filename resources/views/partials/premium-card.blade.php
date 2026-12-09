{{-- One premium madrasah card. The gold "প্রিমিয়াম" badge is always
     visible — a paid placement is never passed off as an organic one.
     Paid never implies verified: only verified madrasahs can be here. --}}
@php($madrasah = $madrasah ?? null)
@if($madrasah)
<div class="rounded-xl bg-white p-5 shadow-sm ring-2 ring-amber-400 hover:ring-amber-500">
    @if($madrasah->coverImageUrl())
        <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="mb-4 block">
            @include('partials.content-image', ['src' => $madrasah->coverImageUrl(), 'alt' => __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]), 'width' => $madrasah->cover_image_width ?? 1200, 'height' => $madrasah->cover_image_height ?? 800, 'class' => 'h-44 w-full rounded-lg object-cover'])
        </a>
    @endif
    <div class="flex items-center gap-2">
        <span class="inline-block rounded-full bg-amber-400 px-3 py-1 text-xs font-bold text-amber-950">{{ __('ui.premium.badge') }}</span>
        <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-900">{{ $madrasah->typeLabel() }}</span>
    </div>
    <h3 class="mt-3 text-lg font-bold leading-snug text-emerald-950">
        <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="hover:underline">{{ $madrasah->displayName() }}</a>
    </h3>
    @if($madrasah->secondaryName())
        <p class="text-sm text-stone-500">{{ $madrasah->secondaryName() }}</p>
    @endif
    <p class="mt-2 text-sm text-stone-600">{{ $madrasah->district?->displayName() }}@if($madrasah->division), {{ $madrasah->division->displayName() }} {{ __('ui.location.division_suffix') }}@endif</p>
    @if($madrasah->admission_open)
        <p class="mt-2 text-sm font-semibold text-emerald-700">{{ __('ui.listing.admission_open') }}</p>
    @endif
</div>
@endif
