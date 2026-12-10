import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

/**
 * Interactive map (Leaflet + OpenStreetMap tiles — free, no API key,
 * no Google Maps JS API and no billing).
 *
 * Any page can show a map by rendering the `partials.map` partial:
 * a <div data-leaflet-map> plus a sibling
 * <script type="application/json" data-map-markers="..."> block with
 * [{lat, lng, name, url}] (type="application/json" is not executable,
 * so it is not blocked by the CSP script-src 'self' rule).
 *
 * No coordinates, no map: the partial renders nothing when the
 * marker list is empty, and the madrasah list below still works
 * without JavaScript at all.
 */
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

// Bangladesh extent (approx): Teknaf/Panchagarh corners. Used only
// when a map asks for data-frame="bangladesh" (homepage): the view
// fits the whole country instead of just the pins, so the map reads
// as Bangladesh — not Bangladesh plus a lot of neighbours.
const BANGLADESH_BOUNDS = L.latLngBounds([
    [20.32, 87.98],
    [26.68, 92.72],
]);

// Brand pin: a small emerald dot with a white ring (styled in
// resources/css/app.css, .map-pin). Premium madrasahs keep the gold
// circle marker below.
const brandPin = L.divIcon({
    className: 'map-pin',
    html: '<span></span>',
    iconSize: [18, 18],
    iconAnchor: [9, 9],
    popupAnchor: [0, -10],
});

function initLeafletMaps() {
    document.querySelectorAll('[data-leaflet-map]').forEach((el) => {
        const dataEl = document.querySelector(`script[data-map-markers="${el.id}"]`);
        if (!dataEl) {
            return;
        }

        let markers = [];
        try {
            markers = JSON.parse(dataEl.textContent);
        } catch {
            return;
        }
        if (!Array.isArray(markers) || markers.length === 0) {
            return;
        }

        const map = L.map(el, { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        const bounds = [];
        markers.forEach((m) => {
            const lat = Number(m.lat);
            const lng = Number(m.lng);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return;
            }
            // Premium madrasahs get a gold pin (free add-on with any
            // active premium placement); the rest get the default pin.
            const marker =
                m.premium === true
                    ? L.circleMarker([lat, lng], {
                          radius: 11,
                          color: '#92400e',
                          weight: 2,
                          fillColor: '#f59e0b',
                          fillOpacity: 0.95,
                      }).addTo(map)
                    : L.marker([lat, lng], { icon: brandPin }).addTo(map);
            // Build the popup with DOM APIs (textContent), never
            // innerHTML — marker names come from stored data.
            // Popup: madrasah name (link) + type and district line.
            const popup = document.createElement('div');
            const link = document.createElement('a');
            link.href = m.url;
            link.textContent = m.name;
            popup.appendChild(link);
            const meta = [m.type, m.place].filter(Boolean).join(' · ');
            if (meta) {
                const metaEl = document.createElement('p');
                metaEl.className = 'map-popup-meta';
                metaEl.textContent = meta;
                popup.appendChild(metaEl);
            }
            marker.bindPopup(popup);
            bounds.push([lat, lng]);
        });

        if (el.dataset.frame === 'bangladesh') {
            // Homepage: fit the whole country (pins ∪ Bangladesh
            // bounds), then stop the user panning far away from it.
            const framed = L.latLngBounds(BANGLADESH_BOUNDS);
            bounds.forEach((b) => framed.extend(b));
            map.fitBounds(framed, { padding: [16, 16] });
            map.setMaxBounds(BANGLADESH_BOUNDS.pad(0.25));
        } else if (bounds.length === 1) {
            map.setView(bounds[0], Number(el.dataset.singleZoom || 13));
        } else if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [24, 24] });
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLeafletMaps);
} else {
    initLeafletMaps();
}
