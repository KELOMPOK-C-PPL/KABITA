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
    };
}(window));
