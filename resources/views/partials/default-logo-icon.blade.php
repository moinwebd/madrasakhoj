{{-- Default institutional icon (mosque) shown when a madrasah has no
     own logo — in the profile header and in listing cards. Never a
     fake official logo. $class: extra classes for size/color.
     $name: optional madrasah name for the aria-label (falls back to
     $madrasah in scope, or empty — the icon must never 500 when a
     caller has no $madrasah variable, e.g. the admin table). --}}
<svg data-logo-fallback xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="currentColor" class="{{ $class ?? 'h-11 w-11 text-emerald-800' }}" role="img" aria-label="{{ __('ui.listing.logo_alt', ['name' => $name ?? (isset($madrasah) ? $madrasah->displayName() : '')]) }}"><path d="M32 4c.8 2.6 3.4 4.4 3.4 7H28.6C28.6 8.4 31.2 6.6 32 4zM32 13c-8.2 4.2-14 9.4-14 16.4h28C46 22.4 40.2 17.2 32 13zM13 31h38v21a2 2 0 0 1-2 2H15a2 2 0 0 1-2-2V31zM6 19h4v33H6V19zm48 0h4v33h-4V19zM28 40a4 4 0 0 1 8 0v12h-8V40z"/></svg>
