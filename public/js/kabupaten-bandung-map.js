/**
 * Kabupaten Bandung Map Mask & Boundary Utilities for Kabita
 * Menyediakan masking bayangan hitam 40% di luar Kabupaten Bandung,
 * garis batas wilayah, dan validasi titik koordinat khusus Kabupaten Bandung.
 */

window.KabBandung = (function() {
    let cachedGeoJson = null;

    /**
     * Memuat GeoJSON batas wilayah Kabupaten Bandung
     */
    function loadGeoJson() {
        if (cachedGeoJson) {
            return Promise.resolve(cachedGeoJson);
        }
        return fetch('/geojson/kabupaten-bandung.geojson')
            .then(function(res) {
                if (!res.ok) throw new Error('Gagal memuat batas Kabupaten Bandung');
                return res.json();
            })
            .then(function(data) {
                cachedGeoJson = data;
                return data;
            });
    }

    /**
     * Algoritma Ray-Casting untuk menentukan apakah titik (lat, lng) berada di dalam Kabupaten Bandung
     * @param {number} lat Latitude
     * @param {number} lng Longitude
     * @param {Array} coords Array koordinat [lng, lat]
     */
    function isInside(lat, lng, coords) {
        if (!coords || coords.length === 0) return true;
        let inside = false;
        const count = coords.length;
        let j = count - 1;

        for (let i = 0; i < count; i++) {
            const xi = coords[i][0]; // lng
            const yi = coords[i][1]; // lat
            const xj = coords[j][0];
            const yj = coords[j][1];

            const intersect = ((yi > lat) !== (yj > lat)) &&
                (lng < (xj - xi) * (lat - yi) / (yj - yi) + xi);

            if (intersect) {
                inside = !inside;
            }
            j = i;
        }

        return inside;
    }

    /**
     * Menerapkan masking bayangan hitam 40% di luar Kabupaten Bandung dan garis batas
     */
    function applyMask(map, geojsonData, options) {
        options = options || {};
        if (!geojsonData || !geojsonData.features || !geojsonData.features[0]) {
            return null;
        }

        const feature = geojsonData.features[0];
        const bandungRing = feature.geometry.coordinates[0];

        // Ring luar dunia (menutupi seluruh peta kecuali lubang Kabupaten Bandung)
        const worldRing = [
            [-180, -90],
            [180, -90],
            [180, 90],
            [-180, 90],
            [-180, -90]
        ];

        // Inverted polygon: ring 0 = dunia luar, ring 1 = lubang Kabupaten Bandung
        const maskFeature = {
            type: 'Feature',
            geometry: {
                type: 'Polygon',
                coordinates: [worldRing, bandungRing]
            }
        };

        // Layer bayangan hitam 40% di luar Kabupaten Bandung
        const maskLayer = L.geoJSON(maskFeature, {
            style: {
                fillColor: '#000000',
                fillOpacity: (typeof options.opacity === 'number') ? options.opacity : 0.40,
                stroke: false,
                weight: 0
            },
            interactive: false
        }).addTo(map);

        // Garis batas administratif Kabupaten Bandung
        const borderLayer = L.geoJSON(geojsonData, {
            style: {
                color: options.borderColor || '#0052CC',
                weight: options.borderWeight || 2.5,
                opacity: 0.9,
                fill: false,
                dashArray: options.dashArray || null
            },
            interactive: false
        }).addTo(map);

        if (options.fitBounds !== false) {
            map.fitBounds(borderLayer.getBounds(), {
                padding: options.padding || [20, 20],
                maxZoom: options.maxZoom || 13
            });
        }

        return {
            maskLayer: maskLayer,
            borderLayer: borderLayer,
            coordinates: bandungRing,
            bounds: borderLayer.getBounds()
        };
    }

    /**
     * Menampilkan popup peringatan bahwa titik berada di luar Kabupaten Bandung
     */
    function showOutsideAlert(map, latlng, customMessage) {
        const msg = customMessage || 'Kabita hanya melayani pelaporan masalah di wilayah administratif Kabupaten Bandung. Titik yang Anda pilih berada di luar wilayah Kabupaten Bandung.';
        const content = 
            '<div class="popup-click" style="text-align: center; padding: 14px 12px; font-family: \'DM Sans\', sans-serif;">' +
                '<div style="width: 40px; height: 40px; margin: 0 auto 10px; border-radius: 50%; background: #fee2e2; display: flex; align-items: center; justify-content: center; font-size: 20px;">' +
                    '⚠️' +
                '</div>' +
                '<strong style="font-size: 13px; color: #dc2626; display: block; margin-bottom: 4px;">Di Luar Kabupaten Bandung</strong>' +
                '<p style="font-size: 11px; color: #64748b; margin: 0 0 10px 0; line-height: 1.5;">' +
                    msg +
                '</p>' +
                '<div style="display:inline-block; font-size: 10px; font-weight: 600; color: #0052cc; background: #ebf3ff; padding: 3px 10px; border-radius: 999px;">' +
                    'Khusus Wilayah Kabupaten Bandung' +
                '</div>' +
            '</div>';

        return L.popup({ maxWidth: 280 })
            .setLatLng(latlng)
            .setContent(content)
            .openOn(map);
    }

    return {
        loadGeoJson: loadGeoJson,
        isInside: isInside,
        applyMask: applyMask,
        showOutsideAlert: showOutsideAlert
    };
})();
