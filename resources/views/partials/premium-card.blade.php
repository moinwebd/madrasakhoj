{{-- One premium madrasah card. The gold "প্রিমিয়াম" badge is always
     visible — a paid placement is never passed off as an organic one.
     Paid never implies verified: only verified madrasahs can be here. --}}
@php($madrasah = $madrasah ?? null)
@if($madrasah)
<article class="card card-hover relative flex h-full flex-col overflow-hidden ring-2 ring-amber-400">
    <span class="absolute inset-x-0 top-0 h-1 bg-amber-400" aria-hidden="true"></span>
    @if($madrasah->coverImageUrl())
        <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="block" tabindex="-1" aria-hidden="true">
            @include('partials.content-image', ['src' => $madrasah->coverImageUrl(), 'alt' => __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]), 'width' => $madrasah->cover_image_width ?? 1200, 'height' => $madrasah->cover_image_height ?? 800, 'class' => 'h-44 w-full object-cover'])
        </a>
    @endif
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="badge-premium">{{ __('ui.premium.badge') }}</span>
            <span class="badge-type">{{ $madrasah->typeLabel() }}</span>
            @if($madrasah->levelLabel())
                <span class="badge-level">{{ $madrasah->levelLabel() }}</span>
            @endif
        </div>
        <h3 class="mt-3 text-lg font-bold text-emerald-950">
            <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="hover:underline">{{ $madrasah->displayName() }}</a>
        </h3>
        @if($madrasah->secondaryName())
            <p class="mt-0.5 text-sm text-stone-500">{{ $madrasah->secondaryName() }}</p>
        @endif
        <p class="mt-2 flex items-start gap-1.5 text-sm text-stone-600">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            <span>{{ $madrasah->district?->displayName() }}@if($madrasah->division), {{ $madrasah->division->displayName() }} {{ __('ui.location.division_suffix') }}@endif</span>
        </p>
        @if($madrasah->admission_open)
            <p class="mt-2"><span class="badge bg-emerald-700 text-white">{{ __('ui.listing.admission_open') }}</span></p>
        @endif
        <div class="mt-auto border-t border-line pt-4">
            <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="btn-gold btn-sm w-full">{{ __('ui.listing.view_profile') }}</a>
        </div>
    </div>
</article>
@endif
