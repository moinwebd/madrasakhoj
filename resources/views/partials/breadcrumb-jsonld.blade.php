{{-- BreadcrumbList JSON-LD (schema.org).
     $items: [['name' => ..., 'url' => ...], ...] in hierarchy order.
     URLs must be the page's canonical URLs; names are the visible
     labels in the current locale (e.g. 'ময়মনসিংহের মাদ্রাসা'). --}}
@php
    $breadcrumbItems = collect($items)->values()->map(fn ($item, $i) => [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'name' => $item['name'],
        'item' => $item['url'],
    ])->all();
@endphp
<script type="application/ld+json">
{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $breadcrumbItems], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
