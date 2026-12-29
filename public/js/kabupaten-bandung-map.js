(function (window) {
    'use strict';

    if (!window.L) {
        return;
    }

    const CENTER = [-7.02, 107.60];
    const FALLBACK_BOUNDS = L.latLngBounds([
        [-7.34, 107.23],
        [-6.79, 107.95],
    ]);
    const BOUNDARY_URL = 'https://raw.githubusercontent.com/JfrAziz/indonesia-district/8d3de3cfe78a0458e1fcab8e612f0a45d9ef5895/id32_jawa_barat/id3204_bandung/id3204_bandung.geojson';

    let boundaryPromise = null;
    let boundaryFeatures = [];

    function pointInRing(latitude, longitude, ring) {
        let inside = false;

        for (let index = 0, previous = ring.length - 1; index < ring.length; previous = index++) {
            const currentPoint = ring[index];
            const previousPoint = ring[previous];
            const currentLongitude = Number(currentPoint[0]);
            const currentLatitude = Number(currentPoint[1]);
            const previousLongitude = Number(previousPoint[0]);
            const previousLatitude = Number(previousPoint[1]);
            const crossesLatitude = (currentLatitude > latitude) !== (previousLatitude > latitude);

            if (crossesLatitude) {
                const intersectionLongitude = ((previousLongitude - currentLongitude)
                    * (latitude - currentLatitude)
                    / (previousLatitude - currentLatitude)) + currentLongitude;

                if (longitude < intersectionLongitude) {
                    inside = !inside;
                }
            }
        }

        return inside;
    }

    function polygonContains(latitude, longitude, rings) {
        if (!rings || !rings.length || !pointInRing(latitude, longitude, rings[0])) {
            return false;
        }

        // GeoJSON rings after the first one are holes.
        return !rings.slice(1).some((hole) => pointInRing(latitude, longitude, hole));
    }

    function geometryContains(latitude, longitude, geometry) {
        if (!geometry || !geometry.coordinates) {
            return false;
        }

        if (geometry.type === 'Polygon') {
            return polygonContains(latitude, longitude, geometry.coordinates);
        }

        if (geometry.type === 'MultiPolygon') {
            return geometry.coordinates.some((polygon) => polygonContains(latitude, longitude, polygon));
        }

        return false;
    }

    function boundaryContains(latitude, longitude) {
        return boundaryFeatures.some((feature) => geometryContains(latitude, longitude, feature.geometry));
    }

    function normalizeDistrictName(name) {
        return String(name || '')
            .toLowerCase()
            .replace(/\b(kecamatan|kec\.?)\b/gi, '')
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function extractDistrictFromFeature(feature) {
        if (!feature || !feature.properties) {
            return '';
        }

        const props = feature.properties;
        const keys = ['district', 'kecamatan', 'WADMKC', 'NAMOBJ', 'NAME_3', 'name', 'nama'];
        for (let i = 0; i < keys.length; i++) {
            const val = props[keys[i]];
            if (typeof val === 'string' && val.trim()) {
                return val.trim();
            }
        }

        return '';
    }

    function findDistrict(latitude, longitude) {
        for (let i = 0; i < boundaryFeatures.length; i++) {
            const feature = boundaryFeatures[i];
            if (geometryContains(latitude, longitude, feature.geometry)) {
                const district = extractDistrictFromFeature(feature);
                if (district) {
                    return district;
                }
            }
        }
        return '';
    }

    function matchSelectOption(selectEl, candidates) {
        if (!selectEl || !selectEl.options) {
            return '';
        }

        const options = Array.from(selectEl.options).filter((opt) => opt.value);
        for (let i = 0; i < candidates.length; i++) {
            const normalizedCandidate = normalizeDistrictName(candidates[i]);
            if (!normalizedCandidate) continue;

            const exact = options.find((opt) => normalizeDistrictName(opt.value) === normalizedCandidate);
            if (exact) return exact.value;

            const partial = options.find((opt) => {
                const normOpt = normalizeDistrictName(opt.value);
                return normOpt && (normOpt.includes(normalizedCandidate) || normalizedCandidate.includes(normOpt));
            });
            if (partial) return partial.value;
        }

        return '';
    }

    function applyWilayahValue(selectEl, tomSelect, matchedValue) {
        if (!matchedValue || !selectEl) return;

        if (tomSelect) {
            if (tomSelect.getValue() !== matchedValue) {
                tomSelect.setValue(matchedValue, false);
            }
        } else if (selectEl.value !== matchedValue) {
            selectEl.value = matchedValue;
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function formatNominatimAddress(data) {
        if (!data) return '';
        const addr = data.address || {};
        const road = [addr.road, addr.house_number].filter(Boolean).join(' ').trim();
        const area = addr.neighbourhood || addr.hamlet || addr.quarter || addr.residential || '';
        const village = addr.village || addr.suburb || '';
        const parts = [road, area, village].filter((item, idx, arr) => item && arr.indexOf(item) === idx);

        if (parts.length) {
            return parts.join(', ');
        }

        if (typeof data.display_name === 'string' && data.display_name.trim()) {
            return data.display_name.split(',').slice(0, 3).map((s) => s.trim()).filter(Boolean).join(', ');
        }

        return '';
    }

    let reverseController = null;

    function resolveLocation(latitude, longitude, options) {
        const opts = options || {};
        const selectEl = opts.wilayahSelect || null;
        const alamatEl = opts.alamatInput || null;
        const tomSelect = opts.tomSelect || null;

        if (alamatEl && !alamatEl.dataset.autoListenerAttached) {
            alamatEl.dataset.autoListenerAttached = '1';
            alamatEl.addEventListener('input', function () {
                alamatEl.dataset.autoFilled = '0';
            });
        }

        const geoDistrict = findDistrict(latitude, longitude);
        if (geoDistrict && selectEl) {
            const matchedGeo = matchSelectOption(selectEl, [geoDistrict]);
            if (matchedGeo) {
                applyWilayahValue(selectEl, tomSelect, matchedGeo);
            }
        }

        if (reverseController) {
            reverseController.abort();
        }
        reverseController = typeof AbortController !== 'undefined' ? new AbortController() : null;

        const backendUrl = '/lapor/reverse-wilayah?lat='
            + encodeURIComponent(latitude)
            + '&lon=' + encodeURIComponent(longitude)
            + '&lng=' + encodeURIComponent(longitude);
        const nominatimUrl = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='
            + encodeURIComponent(latitude)
            + '&lon=' + encodeURIComponent(longitude)
            + '&zoom=18&addressdetails=1&accept-language=id';

        const signal = reverseController ? reverseController.signal : undefined;

        return fetch(backendUrl, {
            headers: { Accept: 'application/json' },
            signal: signal,
        }).then((response) => {
            if (response.ok) return response.json();
            return fetch(nominatimUrl, {
                headers: { Accept: 'application/json' },
                signal: signal,
            }).then((r) => (r.ok ? r.json() : null));
        }).catch(() => {
            return fetch(nominatimUrl, {
                headers: { Accept: 'application/json' },
                signal: signal,
            }).then((r) => (r.ok ? r.json() : null)).catch(() => null);
        }).then((data) => {
            if (!data) return null;

            const addr = data.address || {};
            if (selectEl) {
                const candidates = [
                    geoDistrict,
                    addr.city_district,
                    addr.suburb,
                    addr.district,
                    addr.municipality,
                    addr.county,
                    addr.town,
                    addr.village,
                ].filter(Boolean);

                const matched = matchSelectOption(selectEl, candidates);
                if (matched) {
                    applyWilayahValue(selectEl, tomSelect, matched);
                }
            }

            if (alamatEl) {
                const formatted = formatNominatimAddress(data);
                if (formatted && (alamatEl.value.trim() === '' || alamatEl.dataset.autoFilled === '1')) {
                    alamatEl.value = formatted;
                    alamatEl.dataset.autoFilled = '1';
                }
            }

            return data;
        }).catch(() => null);
    }

    function loadBoundary() {
        if (!boundaryPromise) {
            boundaryPromise = fetch(BOUNDARY_URL, {
                headers: { Accept: 'application/geo+json, application/json' },
                cache: 'force-cache',
            }).then((response) => {
                if (!response.ok) {
                    throw new Error('Batas Kabupaten Bandung gagal dimuat.');
                }

                return response.json();
            }).then((data) => {
                boundaryFeatures = Array.isArray(data.features) ? data.features : [];

                if (!boundaryFeatures.length) {
                    throw new Error('Data batas Kabupaten Bandung kosong.');
                }

                return data;
            });
        }

        return boundaryPromise;
    }

    function create(containerId, options) {
        const config = options || {};
        const map = L.map(containerId, {
            minZoom: config.minZoom || 10,
            maxZoom: config.maxZoom || 19,
            maxBounds: FALLBACK_BOUNDS,
            maxBoundsViscosity: 1,
        }).setView(config.center || CENTER, config.zoom || 10);

        if (!config.skipTiles) {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
        }

        let boundaryReady = false;
        let boundaryFailed = false;
        let boundaryLayer = null;

        const ready = loadBoundary().then((data) => {
            boundaryReady = true;
            boundaryLayer = L.geoJSON(data, {
                style: {
                    color: '#0052CC',
                    weight: 2,
                    opacity: 0.85,
                    fillColor: '#3B82F6',
                    fillOpacity: 0.08,
                },
                interactive: false,
            }).addTo(map);

            const exactBounds = boundaryLayer.getBounds();
            if (exactBounds.isValid()) {
                map.setMaxBounds(exactBounds.pad(0.03));

                if (config.fitBoundary) {
                    map.fitBounds(exactBounds, { padding: [16, 16] });
                }
            }

            return { status: 'ready', boundaryLayer };
        }).catch(() => {
            boundaryFailed = true;

            // Peta tetap dapat digunakan saat sumber GeoJSON sedang tidak
            // tersedia, tetapi memakai batas keselamatan Kabupaten Bandung.
            return { status: 'fallback', boundaryLayer: null };
        });

        function isAllowed(latlng) {
            const latitude = Number(latlng.lat ?? latlng[0]);
            const longitude = Number(latlng.lng ?? latlng[1]);

            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                return false;
            }

            if (boundaryReady) {
                return boundaryContains(latitude, longitude);
            }

            return boundaryFailed && FALLBACK_BOUNDS.contains([latitude, longitude]);
        }

        function rejectMessage() {
            if (!boundaryReady && !boundaryFailed) {
                return 'Batas Kabupaten Bandung sedang dimuat. Tunggu sebentar lalu pilih titik lagi.';
            }

            return 'Titik berada di luar Kabupaten Bandung. Pilih lokasi yang masih berada di dalam batas peta.';
        }

        return {
            map,
            ready,
            isAllowed,
            rejectMessage,
            center: CENTER,
            fallbackBounds: FALLBACK_BOUNDS,
            get boundaryLayer() {
                return boundaryLayer;
            },
        };
    }

    window.KabupatenBandungMap = {
        CENTER,
        BOUNDARY_URL,
        create,
        findDistrict,
        resolveLocation,
    };
}(window));
