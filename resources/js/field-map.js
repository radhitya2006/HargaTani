import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

function createTileLayers() {
    const satellite = L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        { attribution: 'Citra © Esri, Maxar, Earthstar Geographics', maxZoom: 19 },
    );

    const osm = L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        { attribution: '© OpenStreetMap', maxZoom: 19 },
    );

    return { satellite, osm };
}

function approximateAreaHectares(points) {
    if (points.length < 3) return 0;
    const earthRadius = 6378137;
    const closed = [...points, points[0]];
    let sum = 0;
    for (let i = 0; i < closed.length - 1; i++) {
        const [lat1, lng1] = closed[i];
        const [lat2, lng2] = closed[i + 1];
        const rad = Math.PI / 180;
        sum += (lng2 * rad - lng1 * rad) * (2 + Math.sin(lat1 * rad) + Math.sin(lat2 * rad));
    }
    return Math.abs((sum * earthRadius * earthRadius) / 2) / 10000;
}

function initFieldMapEditor(container) {
    if (container.dataset.mapInitialized === 'true') return;
    container.dataset.mapInitialized = 'true';

    const input = document.querySelector(container.dataset.geojsonTarget);
    const summaryEl = document.querySelector(container.dataset.summaryTarget);
    const undoBtn = document.querySelector('[data-field-map-undo]');
    const clearBtn = document.querySelector('[data-field-map-clear]');
    const centerBtn = document.querySelector('[data-field-map-center]');
    const districtSelect = document.querySelector('select[name="district"]');
    const centers = JSON.parse(container.dataset.districtCenters || '{}');

    let initialPoints = [];
    if (input?.value) {
        try {
            const parsed = JSON.parse(input.value);
            const ring = parsed?.coordinates?.[0] || [];
            if (ring.length >= 4) {
                initialPoints = ring.slice(0, -1).map(([lng, lat]) => [Number(lat), Number(lng)]);
            }
        } catch {
            initialPoints = [];
        }
    }

    const defaultCenter = centers[districtSelect?.value]?.lat
        ? [centers[districtSelect.value].lat, centers[districtSelect.value].lng]
        : [-8.541, 115.125];

    const { satellite, osm } = createTileLayers();
    const map = L.map(container, {
        center: initialPoints[0] || defaultCenter,
        zoom: initialPoints.length >= 3 ? 16 : 13,
        layers: [satellite],
    });
    L.control.layers({ 'Citra Satelit': satellite, 'Peta Jalan': osm }, {}, { position: 'topright' }).addTo(map);

    let points = initialPoints;
    let markers = [];
    const polygon = L.polygon(points, {
        color: '#ddee79',
        weight: 3,
        fillColor: '#163e32',
        fillOpacity: 0.35,
    }).addTo(map);

    if (points.length >= 3) {
        map.fitBounds(polygon.getBounds(), { padding: [30, 30] });
    }

    function syncOutputs() {
        polygon.setLatLngs(points);

        if (points.length >= 3) {
            const ring = [...points, points[0]].map(([lat, lng]) => [
                Number(lng.toFixed(7)),
                Number(lat.toFixed(7)),
            ]);
            input.value = JSON.stringify({ type: 'Polygon', coordinates: [ring] });
            const areaHa = approximateAreaHectares(points);
            if (summaryEl) {
                summaryEl.textContent = `${points.length} titik sudut · Estimasi luas ${areaHa.toFixed(2)} ha.`;
            }
        } else {
            input.value = '';
            if (summaryEl) {
                summaryEl.textContent = points.length === 0
                    ? 'Klik minimal 3 titik di peta untuk membentuk polygon lahan.'
                    : `${points.length} titik dipilih — tambahkan minimal ${3 - points.length} titik lagi.`;
            }
        }

        if (undoBtn) undoBtn.disabled = points.length === 0;
        if (clearBtn) clearBtn.disabled = points.length === 0;
    }

    function rebuildMarkers() {
        for (const marker of markers) marker.remove();
        markers = points.map((latlng, index) => {
            const marker = L.circleMarker(latlng, {
                radius: 7,
                color: '#163e32',
                weight: 2,
                fillColor: '#ddee79',
                fillOpacity: 1,
            }).addTo(map);

            marker.bindTooltip(`Titik ${index + 1}`, { direction: 'top' });
            return marker;
        });
    }

    map.on('click', (event) => {
        points.push([event.latlng.lat, event.latlng.lng]);
        rebuildMarkers();
        syncOutputs();
    });

    undoBtn?.addEventListener('click', () => {
        points.pop();
        rebuildMarkers();
        syncOutputs();
    });

    clearBtn?.addEventListener('click', () => {
        points = [];
        rebuildMarkers();
        syncOutputs();
    });

    function centerOnDistrict() {
        const entry = centers[districtSelect?.value];
        if (entry) {
            map.setView([entry.lat, entry.lng], 13);
        }
    }

    centerBtn?.addEventListener('click', centerOnDistrict);
    districtSelect?.addEventListener('change', () => {
        if (points.length === 0) centerOnDistrict();
    });

    rebuildMarkers();
    syncOutputs();
}

function initFieldMapView(container) {
    if (container.dataset.mapInitialized === 'true') return;
    container.dataset.mapInitialized = 'true';

    const geojson = JSON.parse(container.dataset.geojson || 'null');
    const lat = Number(container.dataset.centroidLat || -8.541);
    const lng = Number(container.dataset.centroidLng || 115.125);
    const label = container.dataset.fieldLabel || 'Lahan';

    const { satellite, osm } = createTileLayers();
    const map = L.map(container, {
        center: [lat, lng],
        zoom: 16,
        layers: [satellite],
    });
    L.control.layers({ 'Citra Satelit': satellite, 'Peta Jalan': osm }, {}, { position: 'topright' }).addTo(map);

    if (geojson?.type === 'Polygon') {
        const layer = L.geoJSON(geojson, {
            style: {
                color: '#ddee79',
                weight: 3,
                fillColor: '#163e32',
                fillOpacity: 0.35,
            },
        }).addTo(map);
        layer.bindPopup(label);
        map.fitBounds(layer.getBounds(), { padding: [30, 30] });
    }
}

function initializeFieldMaps() {
    for (const editor of document.querySelectorAll('[data-field-map-editor]')) {
        initFieldMapEditor(editor);
    }
    for (const viewer of document.querySelectorAll('[data-field-map-view]')) {
        initFieldMapView(viewer);
    }
}

initializeFieldMaps();
document.addEventListener('livewire:navigated', initializeFieldMaps);
