@extends('layouts.app')

@section('title', 'Peta Persebaran Masalah Wilayah')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #map { height: calc(100vh - 80px - 68px); min-height: 520px; }
    .leaflet-popup-content-wrapper { border-radius: 16px; box-shadow: 0 12px 32px rgba(15,23,42,0.14); border: 1px solid #e2e8f0; }
    .leaflet-popup-content { margin: 0; padding: 0; }
    .custom-marker { width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.25); display: flex; align-items: center; justify-content: center; font-size: 16px; }
    .popup-inner { padding: 14px 16px 16px; font-family: 'DM Sans', sans-serif; min-width: 245px; max-width: 295px; }
    .popup-click { padding: 16px; font-family: 'DM Sans', sans-serif; min-width: 225px; }
</style>
@endpush

@section('content')
<div class="pt-0">
    {{-- Filter bar (FR-17, FR-18, FR-19 / SCRUM-36) --}}
    <div class="bg-white border-b border-slate-200 px-4 py-3 sticky top-20 z-40">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-1">Filter Peta:</span>

            <input type="text" id="filter-q" placeholder="Cari judul / wilayah..."
                   class="text-xs border border-slate-200 rounded-full px-3.5 py-2 bg-[#F5F8FC] focus:bg-white focus:outline-none focus:border-[#0052CC] w-44 sm:w-52">

            <select id="filter-wilayah" class="text-xs border border-slate-200 rounded-full px-3.5 py-2 bg-white focus:outline-none focus:border-[#0052CC]">
                <option value="">Semua Wilayah</option>
                @foreach($wilayahs as $w)
                    <option value="{{ $w->nama }}">{{ $w->nama }}</option>
                @endforeach
            </select>

            <select id="filter-kategori" class="text-xs border border-slate-200 rounded-full px-3.5 py-2 bg-white focus:outline-none focus:border-[#0052CC]">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $k)
                    <option value="{{ $k->id }}">{{ $k->ikon }} {{ $k->nama_kategori }}</option>
                @endforeach
            </select>

            <select id="filter-status" class="text-xs border border-slate-200 rounded-full px-3.5 py-2 bg-white focus:outline-none focus:border-[#0052CC]">
                <option value="">Semua Status</option>
                <option value="diverifikasi">Terverifikasi</option>
                <option value="diproses">Sedang Ditindaklanjuti</option>
                <option value="selesai">Selesai Ditangani</option>
            </select>

            <select id="filter-keparahan" class="text-xs border border-slate-200 rounded-full px-3.5 py-2 bg-white focus:outline-none focus:border-[#0052CC]">
                <option value="">Semua Keparahan</option>
                <option value="rendah">Rendah</option>
                <option value="sedang">Sedang</option>
                <option value="tinggi">Tinggi</option>
            </select>

            <button id="btn-filter" class="text-xs px-4 py-2 rounded-full bg-[#0052CC] hover:bg-[#003E99] text-white font-semibold transition-colors">
                Terapkan
            </button>

            <span id="count-info" class="text-xs text-slate-500 ml-auto font-semibold"></span>
            <span class="text-xs text-slate-400 hidden lg:inline">Klik area peta untuk melapor di titik tersebut</span>
        </div>
    </div>

    {{-- Map container --}}
    <div id="map"></div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/kabupaten-bandung-map.js') }}"></script>
<script>
const map = L.map('map').setView([-7.0252, 107.5197], 11);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

let markers = L.layerGroup().addTo(map);
let _bandungCoords = null;

// Terapkan bayangan hitam 40% untuk wilayah di luar Kabupaten Bandung
KabBandung.loadGeoJson().then(function(geojson) {
    if (geojson) {
        const maskObj = KabBandung.applyMask(map, geojson, {
            opacity: 0.40, // 40% shade hitam selain Kabupaten Bandung
            borderColor: '#0052CC',
            borderWeight: 2.5,
            fitBounds: true
        });
        if (maskObj) {
            _bandungCoords = maskObj.coordinates;
        }
    }
});

@auth
const _isLoggedIn = true;
const _isWarga    = {{ auth()->user()->role === 'warga' ? 'true' : 'false' }};
const _createUrl  = '{{ route("warga.laporan.create") }}';
const _loginUrl   = '{{ route("login") }}';
const _registerUrl= '{{ route("register") }}';
@else
const _isLoggedIn  = false;
const _isWarga     = false;
const _createUrl   = '';
const _loginUrl    = '{{ route("login") }}';
const _registerUrl = '{{ route("register") }}';
@endauth

const _petaDataUrl = '{{ route("peta.data") }}';

function makeIcon(warna, ikon) {
    return L.divIcon({
        html: '<div class="custom-marker" style="background:' + warna + '">' + ikon + '</div>',
        className: '',
        iconSize: [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -22],
    });
}

function keparahanBadge(level) {
    if (level === 'rendah') return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#dcfce7;color:#15803d;font-weight:600">Rendah</span>';
    if (level === 'sedang') return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#fef9c3;color:#854d0e;font-weight:600">Sedang</span>';
    if (level === 'tinggi') return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#fee2e2;color:#b91c1c;font-weight:600">Tinggi</span>';
    return '';
}

function statusBadge(status, label) {
    var s = 'background:#f1f5f9;color:#334155';
    if (status === 'diverifikasi') s = 'background:#ebf3ff;color:#0052cc';
    if (status === 'diproses')     s = 'background:#fef3c7;color:#b45309';
    if (status === 'selesai')      s = 'background:#d1fae5;color:#065f46';
    return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;' + s + '">' + label + '</span>';
}

function loadMarkers() {
    var q          = document.getElementById('filter-q').value;
    var wilayah    = document.getElementById('filter-wilayah').value;
    var kategoriId = document.getElementById('filter-kategori').value;
    var status     = document.getElementById('filter-status').value;
    var keparahan  = document.getElementById('filter-keparahan').value;

    var params = new URLSearchParams();
    if (q)          params.append('q', q);
    if (wilayah)    params.append('wilayah', wilayah);
    if (kategoriId) params.append('kategori_id', kategoriId);
    if (status)     params.append('status', status);
    if (keparahan)  params.append('keparahan', keparahan);

    var url = _petaDataUrl + (params.toString() ? '?' + params.toString() : '');

    fetch(url)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            markers.clearLayers();
            document.getElementById('count-info').textContent = data.length + ' titik laporan';

            data.forEach(function(l) {
                var icon = makeIcon(l.warna, l.ikon);

                var fotoHtml = l.foto
                    ? '<img src="' + l.foto + '" style="width:100%;height:120px;object-fit:cover;border-radius:10px;margin-bottom:10px" />'
                    : '';

                var tindakHtml = l.tindak_lanjut
                    ? '<div style="background:#f5f8fc;border:1px solid #dbeafe;border-radius:10px;padding:8px 10px;margin:8px 0"><p style="font-size:10px;font-weight:700;color:#0052cc;margin:0 0 3px 0;text-transform:uppercase">Tindak Lanjut Dinas</p><p style="font-size:11px;color:#334155;margin:0;line-height:1.5">' + l.tindak_lanjut + '</p></div>'
                    : '';

                var komentarHtml = l.komentar_count > 0
                    ? '<span style="font-size:11px;color:#64748b">' + l.komentar_count + ' komentar</span>'
                    : '<span style="font-size:11px;color:#94a3b8">0 komentar</span>';

                var buatLaporanBtn = _isWarga
                    ? '<a href="' + _createUrl + '?lat=' + l.latitude + '&lng=' + l.longitude + '" style="display:flex;align-items:center;justify-content:center;gap:5px;background:#ebf3ff;color:#0052cc;padding:7px 14px;border-radius:999px;font-size:11px;font-weight:600;text-decoration:none;margin-top:6px">+ Buat Laporan di Titik Ini</a>'
                    : '';

                var dinasHtml = l.dinas
                    ? '<div style="font-size:10px;color:#0052cc;background:#ebf3ff;padding:2px 8px;border-radius:999px;margin-top:4px;font-weight:600;display:inline-block">' + l.dinas + '</div>'
                    : '';

                var popup =
                    '<div class="popup-inner">' +
                    fotoHtml +
                    '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:6px">' +
                        '<div>' +
                            '<div style="display:flex;align-items:center;gap:5px;margin-bottom:2px">' +
                                '<span style="font-size:16px">' + l.ikon + '</span>' +
                                '<strong style="font-size:12px;color:#0f172a">' + l.kategori + '</strong>' +
                            '</div>' +
                            '<p style="font-size:11px;color:#64748b;margin:0">Kec. ' + l.wilayah + '</p>' +
                            dinasHtml +
                        '</div>' +
                        '<div style="display:flex;flex-direction:column;align-items:flex-end;gap:3px;flex-shrink:0">' +
                            statusBadge(l.status, l.status_label) +
                            keparahanBadge(l.tingkat_keparahan) +
                        '</div>' +
                    '</div>' +
                    '<p style="font-size:13px;font-weight:700;color:#0f172a;margin:6px 0 3px">' + l.judul + '</p>' +
                    '<p style="font-size:12px;color:#475569;margin:0 0 6px;line-height:1.5">' + l.deskripsi + '</p>' +
                    tindakHtml +
                    '<div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px">' +
                        '<span style="font-size:11px;color:#94a3b8">' + l.pelapor + ' &middot; ' + l.tanggal + '</span>' +
                        komentarHtml +
                    '</div>' +
                    '<a href="' + l.url + '" style="display:flex;align-items:center;justify-content:center;gap:6px;background:#0052cc;color:white;padding:8px 14px;border-radius:999px;font-size:12px;font-weight:600;text-decoration:none;margin-top:10px">' +
                        'Lihat Detail Laporan &#8594;' +
                    '</a>' +
                    buatLaporanBtn +
                    '</div>';

                var marker = L.marker([l.latitude, l.longitude], { icon: icon });
                marker.bindPopup(popup, { maxWidth: 305 });

                marker.on('click', function(ev) {
                    L.DomEvent.stopPropagation(ev);
                });

                marker.addTo(markers);
            });
        });
}

map.on('click', function(e) {
    var rawLat = e.latlng.lat;
    var rawLng = e.latlng.lng;

    // Batasi pelaporan khusus Kabupaten Bandung saja
    if (_bandungCoords && !KabBandung.isInside(rawLat, rawLng, _bandungCoords)) {
        KabBandung.showOutsideAlert(map, e.latlng);
        return;
    }

    var lat = rawLat.toFixed(6);
    var lng = rawLng.toFixed(6);
    var actionHtml;

    if (_isLoggedIn && _isWarga) {
        actionHtml =
            '<a href="' + _createUrl + '?lat=' + lat + '&lng=' + lng + '" ' +
            'style="display:flex;align-items:center;justify-content:center;gap:6px;background:#0052cc;color:white;padding:8px 14px;border-radius:999px;font-size:12px;font-weight:600;text-decoration:none">' +
            '+ Buat Laporan di Titik Ini</a>';
    } else if (_isLoggedIn) {
        return;
    } else {
        actionHtml =
            '<p style="font-size:11px;color:#64748b;margin:0 0 10px 0;text-align:center">Masuk sebagai warga untuk mengirim laporan di lokasi ini.</p>' +
            '<div style="display:flex;gap:8px">' +
                '<a href="' + _loginUrl + '" style="flex:1;display:flex;align-items:center;justify-content:center;background:#0052cc;color:white;padding:8px;border-radius:999px;font-size:12px;font-weight:600;text-decoration:none">Masuk</a>' +
                '<a href="' + _registerUrl + '" style="flex:1;display:flex;align-items:center;justify-content:center;background:#ebf3ff;color:#0052cc;padding:8px;border-radius:999px;font-size:12px;font-weight:600;text-decoration:none">Daftar</a>' +
            '</div>';
    }

    var popupContent =
        '<div class="popup-click">' +
            '<div style="margin-bottom:8px">' +
                '<strong style="font-size:13px;color:#0f172a;display:block">Laporkan Masalah di Titik Ini</strong>' +
                '<span style="font-size:10px;color:#94a3b8">' + lat + ', ' + lng + '</span>' +
            '</div>' +
            '<p style="font-size:11px;color:#64748b;margin:0 0 12px 0;line-height:1.5">Temukan masalah fasilitas umum di lokasi ini? Laporkan melalui Kabita.</p>' +
            actionHtml +
        '</div>';

    L.popup({ maxWidth: 280 })
        .setLatLng(e.latlng)
        .setContent(popupContent)
        .openOn(map);
});

document.getElementById('btn-filter').addEventListener('click', loadMarkers);
document.getElementById('filter-q').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') loadMarkers();
});
loadMarkers();

window.addEventListener('resize', function() {
    if (typeof map !== 'undefined' && map) {
        map.invalidateSize();
    }
});
setTimeout(function() {
    if (typeof map !== 'undefined' && map) {
        map.invalidateSize();
    }
}, 500);
</script>
@endpush
