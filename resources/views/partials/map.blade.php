{{-- Interactive map (Leaflet + OpenStreetMap tiles — free, no API key).
     $markers: array of ['lat', 'lng', 'name', 'url', 'type', 'place'].
     Rendered ONLY when there is at least one marker: no verified
     coordinates, no map. The marker data travels in a
     type="application/json" block (not executable, so the CSP
     script-src 'self' rule does not block it). Without JavaScript
     the list on the page still shows every madrasah. The map is
     framed on Bangladesh: several pins fit their bounds, a single
     pin opens at street zoom. --}}
@php
    $markers = $markers ?? [];
    $height = $height ?? 'h-80';
    $id = $id ?? 'map';
    // Optional framing: 'bangladesh' fits the whole country (homepage).
    // Other pages keep the default marker-bounds framing.
    $frame = $frame ?? '';
@endphp
@if(! empty($markers))
    <div id="{{ $id }}" data-leaflet-map data-single-zoom="15" @if($frame !== '') data-frame="{{ $frame }}" @endif class="{{ $height }} z-0 w-full overflow-hidden rounded-[1.25rem] shadow-[0_1px_3px_rgba(58,69,60,0.05),0_10px_28px_rgba(58,69,60,0.05)] ring-1 ring-line" role="application" aria-label="{{ __('ui.map.map_aria') }}"></div>
    <script type="application/json" data-map-markers="{{ $id }}">{!! json_encode(array_values($markers), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <noscript><p class="mt-2 text-sm text-stone-500">{{ __('ui.map.no_js') }}</p></noscript>
@endif
