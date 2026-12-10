{{-- Shared madrasah card — one design for the listing, favorites and
     district / upazila / city pages, so the directory looks like one
     product instead of three similar-but-different lists.
     Variants ($variant):
       'listing'  — compare checkbox + favorite toggle + view button
       'favorite' — remove-from-favorites button (favorites page)
       'link'     — the whole card is a link (place pages)
     $favoriteIds: ids already favorited (listing variant only).
     Every public madrasah here is verified, so the verified badge is
     shown whenever $madrasah->verified is true. --}}
@php
    $madrasah = $madrasah ?? null;
    $variant = $variant ?? 'listing';
    $favoriteIds = $favoriteIds ?? [];
    $isFavorite = $madrasah ? in_array($madrasah->id, $favoriteIds, true) : false;
@endphp
@if($madrasah)
    @if($variant === 'link')
    <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="card card-hover flex h-full flex-col overflow-hidden">
    @else
    <article class="card card-hover flex h-full flex-col overflow-hidden">
    @endif
        <div class="flex flex-1 flex-col p-6">
            {{-- The madrasah's OWN logo only — never the cover photo.
                 No logo → the same default institutional icon as the
                 profile header (never a fake logo, never a photo).
                 mb-5: clear margin below the logo so it never
                 touches the badges / name underneath it. --}}
            <div class="mb-5 flex h-16 w-16 items-center justify-center overflow-hidden rounded-xl border border-line bg-white p-2">
                @if($madrasah->logoImageUrl())
                    <img src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.listing.logo_alt', ['name' => $madrasah->displayName()]) }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain" decoding="async" loading="lazy">
                @else
                    @include('partials.default-logo-icon', ['class' => 'h-10 w-10 text-emerald-800'])
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span class="badge-type">{{ $madrasah->typeLabel() }}</span>
                @if($madrasah->levelLabel())
                    <span class="badge-level">{{ $madrasah->levelLabel() }}</span>
                @endif
                @if($madrasah->verified)
                    <span class="badge-verified">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        {{ __('ui.common.verified') }}
                    </span>
                @endif
            </div>

            <h2 class="mt-4 text-lg font-semibold text-emerald-950">
                @if($variant === 'link')
                    {{ $madrasah->displayName() }}
                @else
                    <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="hover:underline">{{ $madrasah->displayName() }}</a>
                @endif
            </h2>
            @if($madrasah->secondaryName())
                <p class="mt-0.5 text-sm text-stone-500">{{ $madrasah->secondaryName() }}</p>
            @endif

            <p class="mt-2.5 flex items-start gap-1.5 text-sm leading-relaxed text-stone-600">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>
                    @if($madrasah->upazila)
                        {{ $madrasah->upazila->displayName() }} {{ __('ui.location.upazila_suffix') }},
                    @endif
                    {{ $madrasah->district?->displayName() }}@if($madrasah->division), {{ $madrasah->division->displayName() }} {{ __('ui.location.division_suffix') }}@endif
                </span>
            </p>

            @if($madrasah->admission_open)
                <p class="mt-2.5"><span class="badge-admission">{{ __('ui.listing.admission_open') }}</span></p>
            @endif

            @if($variant === 'listing')
                <div class="mt-auto flex items-center justify-between gap-2 border-t border-line pt-5">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-emerald-800">
                        <input type="checkbox" name="ids[]" value="{{ $madrasah->id }}" form="compare-form" class="h-4 w-4 accent-emerald-800"> {{ __('ui.listing.compare') }}
                    </label>
                    <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST">
                        @csrf
                        <button type="submit" aria-label="{{ $isFavorite ? __('ui.listing.remove_favorite_title') : __('ui.listing.add_favorite_title') }}" title="{{ $isFavorite ? __('ui.listing.remove_favorite_title') : __('ui.listing.add_favorite_title') }}" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-semibold transition {{ $isFavorite ? 'text-amber-600' : 'text-stone-500 hover:text-amber-600' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            {{ $isFavorite ? __('ui.listing.favorited') : __('ui.listing.add_favorite') }}
                        </button>
                    </form>
                </div>
                <a href="{{ route('madrasahs.show', $madrasah->slug) }}" class="btn-outline btn-sm mt-4 w-full">{{ __('ui.listing.view_profile') }}</a>
            @elseif($variant === 'favorite')
                <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST" class="mt-auto border-t border-line pt-5">
                    @csrf
                    <button type="submit" class="text-sm font-semibold text-amber-600 hover:underline">{{ __('ui.favorites.remove') }}</button>
                </form>
            @else
                <p class="mt-auto pt-5 text-sm font-semibold text-emerald-800">{{ __('ui.listing.view_profile') }} →</p>
            @endif
        </div>
    @if($variant === 'link')
    </a>
    @else
    </article>
    @endif
@endif
