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
    const locateBtn = document.querySelector('[data-field-map-locate]');
    const locateLabel = locateBtn?.querySelector('[data-field-map-locate-label]');
    const locationStatus = document.querySelector('[data-field-map-location-status]');
    const districtSelect = document.querySelector('select[name="district"]');
    const centers = JSON.parse(container.dataset.districtCenters || '{}');
    const vertexList = document.querySelector('[data-field-vertex-list]');
    const removeVertexBtn = document.querySelector('[data-field-vertex-remove]');
    let selectedPoint = null;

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

    let locating = false;
    let userMovedMap = false;
    let locationMarker;
    let accuracyCircle;
    const canLocate = window.isSecureContext && Boolean(navigator.geolocation);

    function finishLocating(message) {
        locating = false;
        if (locateBtn) {
            locateBtn.disabled = !canLocate;
            locateBtn.removeAttribute('aria-busy');
        }
        if (locateLabel) locateLabel.textContent = 'Gunakan lokasi saya';
        if (locationStatus) locationStatus.textContent = message;
    }

    function locateUser() {
        if (!canLocate || locating || !container.isConnected) return;
        locating = true;
        userMovedMap = false;
        locateBtn.disabled = true;
        locateBtn.setAttribute('aria-busy', 'true');
        locateLabel.textContent = 'Mencari lokasi…';
        locationStatus.textContent = 'Menunggu lokasi perangkat. Izinkan akses lokasi jika browser memintanya. Anda tetap bisa menggeser dan menandai peta.';
        map.locate({ setView: false, watch: false, enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 });
    }

    map.on('locationfound', (event) => {
        if (!locating || !container.isConnected) return;
        const accuracy = Math.round(event.accuracy);
        locationMarker?.remove();
        accuracyCircle?.remove();
        accuracyCircle = L.circle(event.latlng, {
            radius: event.accuracy, color: '#163e32', weight: 1, fillOpacity: 0.08,
            interactive: false, className: 'field-location-accuracy',
        }).addTo(map);
        locationMarker = L.circleMarker(event.latlng, {
            radius: 8, color: '#fffef9', weight: 3, fillColor: '#163e32', fillOpacity: 1,
            interactive: false, className: 'field-location-marker',
        }).addTo(map).bindTooltip('Lokasi perangkat', { permanent: true, direction: 'top', offset: [0, -8] });
        const keepView = userMovedMap;
        if (!keepView) map.fitBounds(event.bounds, { maxZoom: 18, padding: [24, 24], animate: false });
        const advice = accuracy > 100 ? 'Lokasi masih kurang tepat. Periksa posisi pada citra atau coba GPS ponsel.' : 'Periksa posisi, lalu tandai minimal 3 sudut lahan.';
        finishLocating(`Lokasi perangkat ditemukan. Perkiraan akurasi ±${accuracy.toLocaleString('id-ID')} m. ${keepView ? 'Peta tetap di posisi pilihan Anda. ' : ''}${advice}`);
    });
    map.on('locationerror', (event) => {
        if (!locating || !container.isConnected) return;
        const messages = {
            1: 'Izin lokasi belum diberikan. Periksa izin lokasi browser/perangkat, atau geser peta untuk mencari lahan.',
            2: 'Lokasi perangkat belum tersedia. Aktifkan layanan lokasi lalu coba lagi, atau cari lahan dengan menggeser peta.',
            3: 'Pencarian lokasi terlalu lama. Coba lagi di area dengan sinyal lebih baik, atau geser peta secara manual.',
        };
        finishLocating(messages[event.code] ?? 'Lokasi belum berhasil ditemukan. Coba lagi atau geser peta secara manual.');
    });
    map.on('dragstart zoomstart click', () => { userMovedMap = true; });
    locateBtn?.addEventListener('click', locateUser);
    if (locateBtn) {
        locateBtn.disabled = !canLocate;
        if (!canLocate) {
            finishLocating(window.isSecureContext
                ? 'Browser ini belum mendukung akses lokasi. Anda tetap bisa menggeser dan menandai peta.'
                : 'Lokasi perangkat memerlukan HTTPS atau localhost. Anda tetap bisa menggeser dan menandai peta.');
        } else if (initialPoints.length === 0 && navigator.permissions?.query) {
            // Reuse existing consent only; the first permission prompt needs a button click.
            navigator.permissions.query({ name: 'geolocation' }).then((permission) => {
                if (permission.state === 'granted' && points.length === 0 && !userMovedMap) locateUser();
            }).catch(() => {});
        }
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
                    ? 'Tandai minimal 3 sudut lahan pada peta.'
                    : `${points.length} titik dipilih. Tambahkan minimal ${3 - points.length} sudut lagi.`;
            }
        }

        if (undoBtn) undoBtn.disabled = points.length === 0;
        if (clearBtn) clearBtn.disabled = points.length === 0;
    }

    function rebuildMarkers() {
        for (const marker of markers) marker.remove();
        if (selectedPoint >= points.length) selectedPoint = null;
        markers = points.map((latlng, index) => {
            const marker = L.marker(latlng, {
                draggable: true, keyboard: true, autoPan: true, title: `Titik batas ${index + 1}`,
                icon: L.divIcon({ className: 'field-boundary-handle', iconSize: [44, 44], iconAnchor: [22, 22] }),
            }).addTo(map);
            marker.bindTooltip(`Titik ${index + 1}`, { direction: 'top' });
            marker.on('click', () => { selectedPoint = index; updateSelection(); });
            marker.on('dragstart', () => { userMovedMap = true; selectedPoint = index; updateSelection(); });
            marker.on('drag', () => { const point = marker.getLatLng(); points[index] = [point.lat, point.lng]; syncOutputs(); });
            marker.getElement()?.addEventListener('keydown', (event) => {
                const movements = { ArrowUp: [1,0], ArrowDown: [-1,0], ArrowLeft: [0,-1], ArrowRight: [0,1] };
                if (!movements[event.key]) return;
                event.preventDefault(); event.stopPropagation(); userMovedMap = true;
                const distance = event.shiftKey ? .0001 : .00001;
                const [lat, lng] = points[index]; const [dy, dx] = movements[event.key];
                points[index] = [lat + dy * distance, lng + dx * distance];
                marker.setLatLng(points[index]); selectedPoint = index; updateSelection(); syncOutputs();
            });
            return marker;
        });
        if (vertexList) {
            vertexList.replaceChildren(new Option(points.length ? 'Pilih titik untuk diperbaiki' : 'Belum ada titik', ''));
            points.forEach((_, index) => vertexList.add(new Option(`Titik ${index + 1}`, String(index))));
        }
        updateSelection();
    }

    function updateSelection() {
        if (vertexList) vertexList.value = selectedPoint === null ? '' : String(selectedPoint);
        if (removeVertexBtn) removeVertexBtn.disabled = selectedPoint === null;
        markers.forEach((marker, index) => marker.getElement()?.setAttribute('aria-pressed', String(index === selectedPoint)));
    }

    vertexList?.addEventListener('change', () => { selectedPoint = vertexList.value === '' ? null : Number(vertexList.value); updateSelection(); });
    removeVertexBtn?.addEventListener('click', () => {
        if (selectedPoint === null) return;
        points.splice(selectedPoint, 1); selectedPoint = null; userMovedMap = true; rebuildMarkers(); syncOutputs();
    });

    map.on('click', (event) => {
        if (event.originalEvent?.target.closest('.field-boundary-handle')) return;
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
        userMovedMap = true;
        const entry = centers[districtSelect?.value];
        if (entry) {
            map.setView([entry.lat, entry.lng], 13);
        }
    }

    centerBtn?.addEventListener('click', centerOnDistrict);
    container.addEventListener('field-map:resize', () => map.invalidateSize({ animate: false }));
    districtSelect?.addEventListener('change', () => {
        if (points.length === 0) centerOnDistrict();
    });

    const searchInput = document.querySelector('[data-field-place-input]');
    const searchButton = document.querySelector('[data-field-place-search]');
    const searchStatus = document.querySelector('[data-field-search-status]');
    const searchResults = document.querySelector('[data-field-search-results]');
    if (searchButton && searchInput && searchResults && searchStatus) {
        searchButton.disabled = false;
        async function searchPlace() {
            if (searchButton.disabled) return;
            const query = searchInput.value.trim();
            if (query.length < 3) { searchStatus.textContent = 'Isi nama tempat atau koordinat lintang, bujur.'; return; }
            searchButton.disabled = true; searchButton.setAttribute('aria-busy', 'true'); searchResults.replaceChildren();
            searchStatus.textContent = 'Mencari lokasi…';
            try {
                const url = new URL(container.dataset.searchUrl, location.origin); url.searchParams.set('q', query);
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Lokasi belum bisa dicari. Coba lagi.');
                if (!container.isConnected) return;
                for (const place of data.results) {
                    const button = document.createElement('button'); button.type = 'button'; button.textContent = place.label;
                    button.addEventListener('click', () => {
                        userMovedMap = true;
                        map.setView([place.lat, place.lng], place.label.startsWith('Koordinat ') ? 17 : 15, { animate: false });
                        searchStatus.textContent = `Peta menuju ${place.label}. Periksa area dan tandai batas lahan Anda.`;
                        searchResults.replaceChildren();
                        searchButton.focus();
                    });
                    searchResults.append(button);
                }
                searchStatus.textContent = data.results.length ? 'Pilih salah satu lokasi. Titik batas yang ada tetap dipertahankan.' : 'Tempat belum ditemukan. Coba nama desa dan kabupaten, koordinat, atau lokasi perangkat.';
            } catch (error) { searchStatus.textContent = error.message || 'Pencarian gagal. Coba lagi atau gunakan lokasi perangkat.'; }
            finally { searchButton.disabled = false; searchButton.removeAttribute('aria-busy'); }
        }
        searchButton.addEventListener('click', searchPlace);
        searchInput.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); searchPlace(); } });
    }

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
        const caption = document.createElement('span'); caption.textContent = label;
        layer.bindPopup(caption);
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
