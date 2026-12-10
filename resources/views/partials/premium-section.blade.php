{{-- Premium listing section (paid placements). Max 3 per placement
     per page — enforced in App\Support\Premium, never just in the view.
     Google AdSense: the ad slots for later AdSense work are reserved
     BELOW this section — do NOT place AdSense ads inside or directly
     next to the premium section, so a paying madrasah never sits
     beside a competitor's Google ad. --}}
@php($premiumMadrasahs = $premiumMadrasahs ?? collect())
@if($premiumMadrasahs->isNotEmpty())
<section class="mt-10">
    <div class="flex items-baseline gap-3">
        <h2 class="section-title">{{ $heading ?? __('ui.premium.heading') }}</h2>
        <span class="badge-premium">{{ __('ui.premium.badge') }}</span>
    </div>
    <p class="mt-1 text-sm text-stone-500">{{ __('ui.premium.paid_note') }}</p>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($premiumMadrasahs as $premiumMadrasah)
            @include('partials.premium-card', ['madrasah' => $premiumMadrasah])
        @endforeach
    </div>
</section>
@endif
