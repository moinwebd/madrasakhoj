@extends('layouts.app')

@section('title', $madrasah->displayName() . ' — ' . __('ui.site_name'))
@section('meta_description', __('ui.seo.profile_meta', ['name' => $madrasah->displayName(), 'district' => $madrasah->district?->displayName() ?? '', 'type' => $madrasah->typeLabel()]))
@section('canonical', url('/madrasahs/' . $madrasah->slug))
@section('og_url', url('/madrasahs/' . $madrasah->slug))
@section('og_type', 'profile')
{{-- OG image: the cover photo when the madrasah has one, else its
     own logo, else the square site logo fallback from the layout.
     coverImageUrl()/logoImageUrl() are relative on purpose (see the
     model) — OG needs an absolute URL, so wrap in url() here. --}}
@if($madrasah->coverImageUrl())
    @section('og_image', url($madrasah->coverImageUrl()))
    @section('og_image_alt', __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]))
@elseif($madrasah->logoImageUrl())
    @section('og_image', url($madrasah->logoImageUrl()))
    @section('og_image_alt', __('ui.listing.logo_alt', ['name' => $madrasah->displayName()]))
@endif

@push('head')
{{-- JSON-LD: only fields that actually exist are emitted.
     Missing fields are left out entirely — never invented. --}}
@php
    $schema = array_filter([
        '@'.'context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => $madrasah->name,
        'alternateName' => $madrasah->name_bn,
        'description' => $madrasah->description,
        'telephone' => $madrasah->phone,
        'email' => $madrasah->email,
        'url' => $madrasah->website ?: url('/madrasahs/' . $madrasah->slug),
        'foundingDate' => $madrasah->founded_year ? (string) $madrasah->founded_year : null,
        'logo' => $madrasah->logoImageUrl() ? url($madrasah->logoImageUrl()) : null,
        'identifier' => $madrasah->eiin
            ? ['@type' => 'PropertyValue', 'name' => 'EIIN', 'value' => $madrasah->eiin]
            : ($madrasah->elhaqi_number
                ? ['@type' => 'PropertyValue', 'name' => 'Elhaqi Number'.($madrasah->board ? ' ('.$madrasah->board.')' : ''), 'value' => $madrasah->elhaqi_number]
                : null),
    ], fn ($v) => $v !== null && $v !== '');
    if ($madrasah->address || $madrasah->district || $madrasah->upazila) {
        $schema['address'] = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $madrasah->address,
            'addressLocality' => $madrasah->upazila?->displayName(),
            'addressRegion' => $madrasah->district?->displayName(),
            'addressCountry' => 'BD',
        ], fn ($v) => $v !== null && $v !== '');
    }
    // Geo coordinates only when verified coordinates exist.
    if ($madrasah->hasCoordinates()) {
        $schema['geo'] = [
            '@type' => 'GeoCoordinates',
            'latitude' => $madrasah->latitude,
            'longitude' => $madrasah->longitude,
        ];
    }
    // AggregateRating only when at least one APPROVED review exists —
    // never a made-up rating.
    if ($averageRating !== null) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $averageRating,
            'reviewCount' => $reviewsCount,
        ];
    }
@endphp
<script type="application/ld+json">
{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
{{-- Breadcrumb: Home > District > Upazila (when known) > Madrasah. --}}
@php
    $breadcrumbItems = [
        ['name' => __('ui.site_name'), 'url' => url('/')],
    ];
    if ($madrasah->district) {
        $breadcrumbItems[] = ['name' => $madrasah->district->madrasahsLabel(), 'url' => url('/jela/' . $madrasah->district->slug)];
    }
    if ($madrasah->upazila) {
        $breadcrumbItems[] = ['name' => $madrasah->upazila->madrasahsLabel(), 'url' => url('/upazila/' . $madrasah->upazila->slug)];
    }
    $breadcrumbItems[] = ['name' => $madrasah->displayName(), 'url' => url('/madrasahs/' . $madrasah->slug)];
@endphp
@include('partials.breadcrumb-jsonld', ['items' => $breadcrumbItems])
@endpush

@section('content')
<a href="{{ route('madrasahs.index') }}" class="link text-sm">{{ __('ui.profile.back') }}</a>

{{-- Profile header: wide cover band (16:5) with the madrasah logo
     overlapping its bottom-left corner. No cover → a solid branded
     emerald band (never a generic photo). No logo → a default
     institutional icon (never a fake official logo). --}}
<article class="card mt-3 overflow-hidden">
    <div class="relative">
        @if($madrasah->coverImageUrl())
            @include('partials.content-image', ['src' => $madrasah->coverImageUrl(), 'alt' => __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]), 'width' => $madrasah->cover_image_width ?? 1200, 'height' => $madrasah->cover_image_height ?? 800, 'class' => 'aspect-[16/7] w-full object-cover sm:aspect-[16/5]', 'lazy' => false, 'fetchpriority' => 'high'])
        @else
            <div class="flex aspect-[16/7] w-full items-center justify-center bg-emerald-900 sm:aspect-[16/5]" role="img" aria-label="{{ __('ui.listing.cover_alt', ['name' => $madrasah->displayName()]) }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="currentColor" class="h-20 w-20 text-white/10 sm:h-28 sm:w-28" aria-hidden="true"><path d="M32 4c.8 2.6 3.4 4.4 3.4 7H28.6C28.6 8.4 31.2 6.6 32 4zM32 13c-8.2 4.2-14 9.4-14 16.4h28C46 22.4 40.2 17.2 32 13zM13 31h38v21a2 2 0 0 1-2 2H15a2 2 0 0 1-2-2V31zM6 19h4v33H6V19zm48 0h4v33h-4V19zM28 40a4 4 0 0 1 8 0v12h-8V40z"/></svg>
            </div>
        @endif
        <div class="absolute bottom-0 left-4 translate-y-1/2 sm:left-6">
            <div class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 shadow-md ring-1 ring-line sm:h-28 sm:w-28">
                @if($madrasah->logoImageUrl())
                    <img src="{{ $madrasah->logoImageUrl() }}" alt="{{ __('ui.listing.logo_alt', ['name' => $madrasah->displayName()]) }}" width="{{ $madrasah->logo_image_width ?? 512 }}" height="{{ $madrasah->logo_image_height ?? 512 }}" class="h-full w-full object-contain" decoding="async">
                @else
                    @include('partials.default-logo-icon', ['class' => 'h-11 w-11 text-emerald-800 sm:h-16 sm:w-16'])
                @endif
            </div>
        </div>
    </div>
    {{-- pt-14 / sm:pt-18: the overlapping logo is 80px (mobile) /
         112px (desktop), half of it (40px / 56px) hangs below the
         cover — so the content needs 56px / 72px of top padding to
         leave a clear 16px margin below the logo before the badges
         and the name. The old pt-12 / pt-16 left only 8px and the
         logo looked stuck to the name. --}}
    <div class="p-6 pt-14 sm:pt-18">
        <div class="flex flex-wrap gap-1.5">
            <span class="badge-type">{{ $madrasah->typeLabel() }}</span>
            @if($madrasah->levelLabel())
                <span class="badge-level">{{ $madrasah->levelLabel() }}</span>
            @endif
            @if($madrasah->genderLabel())
                <span class="badge-gender">{{ $madrasah->genderLabel() }}</span>
            @endif
            @if($madrasah->residential)
                <span class="badge-soft">{{ __('ui.fields.residential') }}</span>
            @endif
            @if($madrasah->admission_open)
                <span class="badge-admission">{{ __('ui.profile.admission_ongoing') }}</span>
            @endif
            @if($madrasah->verified)
                <span class="badge-verified">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    {{ __('ui.common.verified') }}
                </span>
            @endif
            @if($madrasah->isPremium())
                <span class="badge-premium">{{ __('ui.premium.badge') }}</span>
            @endif
        </div>

        <h1 class="mt-4 text-2xl font-semibold text-emerald-950 sm:text-3xl">{{ $madrasah->displayName() }}</h1>
        @if($madrasah->secondaryName())
            <p class="mt-1 text-stone-500">{{ $madrasah->secondaryName() }}</p>
        @endif
        @if($madrasah->upazila || $madrasah->district || $madrasah->division)
            <p class="mt-2 flex items-center gap-1.5 text-sm text-stone-500">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>@if($madrasah->upazila){{ $madrasah->upazila->displayName() }} {{ __('ui.location.upazila_suffix') }}, @endif @if($madrasah->district){{ $madrasah->district->displayName() }}@endif @if($madrasah->division), {{ $madrasah->division->displayName() }} {{ __('ui.location.division_suffix') }}@endif</span>
            </p>
        @endif

        <div class="mt-4 flex flex-wrap gap-2">
            <form action="{{ route('favorites.toggle', $madrasah->slug) }}" method="POST">
                @csrf
                <button type="submit" class="btn-outline btn-sm">{{ $isFavorite ? __('ui.profile.favorite_remove') : __('ui.profile.favorite_add') }}</button>
            </form>
            <a href="{{ route('claims.create', $madrasah->slug) }}" class="btn-outline btn-sm">{{ __('ui.profile.claim_link') }}</a>
        </div>

        @if($madrasah->description)
            <p class="mt-5 leading-relaxed">{{ $madrasah->description }}</p>
        @endif
    </div>
</article>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        {{-- Facts --}}
        <section class="card p-6">
            <h2 class="section-title">{{ __('ui.profile.details_heading') }}</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                @if($madrasah->address)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.profile.address') }}</dt><dd class="mt-0.5">{{ $madrasah->address }}</dd></div>
                @endif
                <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.profile.district_division') }}</dt>
                    <dd class="mt-0.5">
                        @if($madrasah->upazila)
                            <a href="{{ route('upazilas.show', $madrasah->upazila->slug) }}" class="link">{{ $madrasah->upazila->displayName() }}</a> {{ __('ui.location.upazila_suffix') }},
                        @endif
                        @if($madrasah->union)
                            {{ $madrasah->union->displayName() }} {{ __('ui.location.union_suffix') }},
                        @endif
                        @if($madrasah->village)
                            {{ $madrasah->village->displayName() }} {{ __('ui.location.village_suffix') }},
                        @endif
                        @if($madrasah->district)
                            <a href="{{ route('districts.show', $madrasah->district->slug) }}" class="link">{{ $madrasah->district->displayName() }}</a>
                        @endif
                        @if($madrasah->division)
                            , {{ $madrasah->division->displayName() }} {{ __('ui.location.division_suffix') }}
                        @endif
                    </dd>
                </div>
                @if($madrasah->founded_year)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.founded_year') }}</dt><dd class="mt-0.5">{{ \App\Support\Numbers::format($madrasah->founded_year) }}</dd></div>
                @endif
                @if($madrasah->muhtamim)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.muhtamim') }}</dt><dd class="mt-0.5">{{ $madrasah->muhtamim }}</dd></div>
                @endif
                @if($madrasah->teachers_count)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.teachers_count') }}</dt><dd class="mt-0.5">{{ \App\Support\Numbers::format($madrasah->teachers_count) }}</dd></div>
                @endif
                @if($madrasah->students_count)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.students_count') }}</dt><dd class="mt-0.5">{{ \App\Support\Numbers::format($madrasah->students_count) }}</dd></div>
                @endif
                @if($madrasah->eiin)
                    <div><dt class="text-sm font-semibold text-stone-500">EIIN</dt><dd class="mt-0.5">{{ $madrasah->eiin }}</dd></div>
                @endif
                @if($madrasah->elhaqi_number)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.elhaqi_number') }}</dt><dd class="mt-0.5">{{ $madrasah->elhaqi_number }}</dd></div>
                @endif
                @if($madrasah->board)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.board') }}</dt><dd class="mt-0.5">{{ $madrasah->board }}</dd></div>
                @endif
                @if($madrasah->departments)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.departments') }}</dt><dd class="mt-0.5 whitespace-pre-line">{{ $madrasah->departments }}</dd></div>
                @endif
                @if($madrasah->facilities)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.facilities') }}</dt><dd class="mt-0.5 whitespace-pre-line">{{ $madrasah->facilities }}</dd></div>
                @endif
                @if($madrasah->boards)
                    <div><dt class="text-sm font-semibold text-stone-500">{{ __('ui.fields.boards') }}</dt><dd class="mt-0.5 whitespace-pre-line">{{ $madrasah->boards }}</dd></div>
                @endif
            </dl>
        </section>

        {{-- Admission info (Phase 2): open/closed + free-text details. --}}
        @if($madrasah->admission_open || $madrasah->admission_info)
            <section class="card border-emerald-700/20 bg-emerald-50/50 p-6">
                <h2 class="section-title">{{ __('ui.profile.admission_heading') }}</h2>
                @if($madrasah->admission_open)
                    <p class="mt-3"><span class="badge-admission">{{ __('ui.profile.admission_ongoing') }}</span></p>
                @endif
                @if($madrasah->admission_info)
                    <p class="mt-3 whitespace-pre-line leading-relaxed">{{ $madrasah->admission_info }}</p>
                @endif
            </section>
        @endif

        @if($madrasah->jobs->isNotEmpty())
            <section class="card p-6">
                <h2 class="section-title">{{ __('ui.profile.jobs_at') }}</h2>
                <ul class="mt-3 space-y-2">
                    @foreach($madrasah->jobs as $job)
                        <li><a href="{{ route('jobs.show', $job->id) }}" class="link">{{ $job->title }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Verified reviews: only admin-approved reviews are shown,
             with the average rating. A pending review is never visible here. --}}
        <section class="card p-6">
            <h2 class="section-title">{{ __('ui.profile.reviews_heading') }}</h2>

            @if($averageRating !== null)
                <p class="mt-3 text-lg">
                    <span class="font-bold text-amber-900">{{ str_repeat('★', (int) round($averageRating)) }}{{ str_repeat('☆', 5 - (int) round($averageRating)) }}</span>
                    <span class="font-bold">{{ \App\Support\Numbers::format(number_format($averageRating, 1)) }}</span>
                    <span class="text-sm text-stone-500">({{ trans_choice('ui.counts.reviews', $reviewsCount, ['count' => \App\Support\Numbers::format($reviewsCount)]) }})</span>
                </p>
            @else
                <p class="mt-3 text-sm text-stone-500">{{ __('ui.profile.no_reviews') }}</p>
            @endif

            @if($madrasah->approvedReviews->isNotEmpty())
                <ul class="mt-4 space-y-3">
                    @foreach($madrasah->approvedReviews as $review)
                        <li class="rounded-xl bg-stone-50 p-4 ring-1 ring-line">
                            <p class="text-sm">
                                <span class="font-bold text-emerald-900">{{ $review->name }}</span>
                                <span class="ml-2 font-bold text-amber-900">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                                <span class="ml-2 text-stone-600">{{ $review->created_at->format('d/m/Y') }}</span>
                            </p>
                            <p class="mt-2">{{ $review->comment }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form action="{{ route('reviews.store', $madrasah->slug) }}" method="POST" class="mt-6 rounded-xl bg-emerald-50/60 p-4 ring-1 ring-emerald-100">
                @csrf
                <h3 class="font-semibold text-emerald-950">{{ __('ui.profile.write_review') }}</h3>
                <p class="field-hint">{{ __('ui.profile.review_note') }}</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="review-name" class="field-label">{{ __('ui.profile.your_name') }} *</label>
                        <input id="review-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="field">
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="review-rating" class="field-label">{{ __('ui.profile.rating') }} *</label>
                        <select id="review-rating" name="rating" required class="field">
                            <option value="">{{ __('ui.common.choose') }}</option>
                            <option value="5" @selected(old('rating') == '5')>{{ __('ui.profile.rating_5') }}</option>
                            <option value="4" @selected(old('rating') == '4')>{{ __('ui.profile.rating_4') }}</option>
                            <option value="3" @selected(old('rating') == '3')>{{ __('ui.profile.rating_3') }}</option>
                            <option value="2" @selected(old('rating') == '2')>{{ __('ui.profile.rating_2') }}</option>
                            <option value="1" @selected(old('rating') == '1')>{{ __('ui.profile.rating_1') }}</option>
                        </select>
                        @error('rating')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="mt-3">
                    <label for="review-comment" class="field-label">{{ __('ui.profile.your_comment') }} *</label>
                    <textarea id="review-comment" name="comment" required maxlength="2000" rows="3" class="field">{{ old('comment') }}</textarea>
                    @error('comment')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary mt-4">{{ __('ui.profile.submit_review') }}</button>
            </form>
        </section>
    </div>

    <aside class="space-y-6">
        {{-- Contact --}}
        @if($madrasah->phone || $madrasah->email || $madrasah->website)
            <section class="card p-6">
                <h2 class="section-title">{{ __('ui.profile.contact_heading') }}</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @if($madrasah->phone)
                        <li>
                            <span class="block text-xs font-semibold text-stone-500">{{ __('ui.profile.phone') }}</span>
                            <a href="{{ route('madrasahs.contact', [$madrasah->slug, 'phone']) }}" class="mt-0.5 inline-block font-semibold text-emerald-800 hover:underline">{{ $madrasah->phone }}</a>
                        </li>
                    @endif
                    @if($madrasah->email)
                        <li>
                            <span class="block text-xs font-semibold text-stone-500">{{ __('ui.profile.email') }}</span>
                            <a href="{{ route('madrasahs.contact', [$madrasah->slug, 'email']) }}" class="mt-0.5 inline-block break-all font-semibold text-emerald-800 hover:underline">{{ $madrasah->email }}</a>
                        </li>
                    @endif
                    @if($madrasah->website)
                        <li>
                            <span class="block text-xs font-semibold text-stone-500">{{ __('ui.profile.website') }}</span>
                            <a href="{{ route('madrasahs.contact', [$madrasah->slug, 'website']) }}" target="_blank" rel="noopener" class="mt-0.5 inline-block break-all font-semibold text-emerald-800 hover:underline">{{ $madrasah->website }}</a>
                        </li>
                    @endif
                </ul>
            </section>
        @endif

        {{-- Map + directions: only when verified coordinates exist. Without
             them there is no pin and no directions link — the name search
             link below is kept as the fallback. --}}
        @if($madrasah->hasCoordinates())
            <section class="card p-6">
                <h2 class="section-title">{{ __('ui.map.heading') }}</h2>
                <div class="mt-4">@include('partials.map', ['markers' => [$madrasah->mapMarker()], 'height' => 'h-72', 'id' => 'map-profile'])</div>
                <a class="btn-primary mt-4 w-full" href="{{ $madrasah->directionsUrl() }}" target="_blank" rel="noopener">{{ __('ui.map.directions') }}</a>
            </section>
        @elseif($madrasah->address)
            <section class="card p-6">
                <h2 class="section-title">{{ __('ui.map.heading') }}</h2>
                <a class="btn-primary mt-4 w-full" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($madrasah->name . ' ' . $madrasah->address) }}" target="_blank" rel="noopener">{{ __('ui.profile.view_on_map') }}</a>
            </section>
        @endif

        {{-- Verification & sources --}}
        <section class="card p-6 text-sm text-stone-500">
            <h2 class="section-title">{{ __('ui.profile.verification_heading') }}</h2>
            @if($madrasah->source)
                <p class="mt-3">{{ __('ui.profile.source') }}: {{ $madrasah->source }}</p>
            @endif
            @if($madrasah->last_verified_at)
                <p class="mt-1">{{ __('ui.profile.last_verified') }}: {{ $madrasah->last_verified_at->format('d/m/Y') }}</p>
            @endif
            <p class="mt-1">{{ __('ui.profile.last_updated') }}: {{ $madrasah->updated_at->format('d/m/Y') }}</p>
            @if($madrasah->data_notes)
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-amber-900">{{ __('ui.profile.pending_verification') }}: {{ $madrasah->data_notes }}</p>
            @endif
            <p class="mt-3">{{ __('ui.profile.correction_note') }}</p>
        </section>

        {{-- "তথ্য ভুল আছে?" — public wrong-info report. Saved as pending
             only; it never changes the profile. --}}
        <section class="card p-6">
            <h2 class="section-title">{{ __('ui.profile.report_heading') }}</h2>
            <p class="mt-1 text-sm text-stone-500">{{ __('ui.profile.report_intro') }}</p>
            <form action="{{ route('reports.store', $madrasah->slug) }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="report-name" class="field-label">{{ __('ui.profile.report_name') }} *</label>
                    <input id="report-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="field">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="report-contact" class="field-label">{{ __('ui.profile.report_contact') }}</label>
                    <input id="report-contact" type="text" name="contact" value="{{ old('contact') }}" maxlength="255" class="field">
                    @error('contact')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="report-message" class="field-label">{{ __('ui.profile.report_message') }} *</label>
                    <textarea id="report-message" name="message" required maxlength="2000" rows="3" class="field">{{ old('message') }}</textarea>
                    @error('message')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-outline">{{ __('ui.profile.report_submit') }}</button>
            </form>
        </section>
    </aside>
</div>

@if($relatedMadrasahs->isNotEmpty())
    <section class="mt-10">
        <h2 class="section-title">{{ __('ui.profile.related_heading') }}</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($relatedMadrasahs as $related)
                @include('partials.madrasah-card', ['madrasah' => $related, 'variant' => 'link'])
            @endforeach
        </div>
    </section>
@endif
@endsection
