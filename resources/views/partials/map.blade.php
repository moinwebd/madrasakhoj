{{-- Interactive map (Leaflet + OpenStreetMap tiles — free, no API key).
     $markers: array of ['lat', 'lng', 'name', 'url'].
     Rendered ONLY when there is at least one marker: no verified
     coordinates, no map. The marker data travels in a
     type="application/json" block (not executable, so the CSP
     script-src 'self' rule does not block it). Without JavaScript
     the list on the page still shows every madrasah. --}}
@php
    $markers = $markers ?? [];
    $height = $height ?? 'h-80';
    $id = $id ?? 'map';
@endphp
@if(! empty($markers))
    <div id="{{ $id }}" data-leaflet-map data-single-zoom="15" class="{{ $height }} z-0 w-full rounded-xl ring-1 ring-stone-200" role="application" aria-label="{{ __('ui.map.map_aria') }}"></div>
    <script type="application/json" data-map-markers="{{ $id }}">{!! json_encode(array_values($markers), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <noscript><p class="mt-2 text-sm text-stone-500">{{ __('ui.map.no_js') }}</p></noscript>
@endif
