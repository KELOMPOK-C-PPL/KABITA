@extends('layouts.app')

@section('title', 'Peta Persebaran Masalah Wilayah')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #map { height: calc(100vh - 80px - 76px); min-height: 520px; }
    .leaflet-popup-content-wrapper { border-radius: 16px; box-shadow: 0 12px 32px rgba(15,23,42,0.14); border: 1px solid #e2e8f0; }
    .leaflet-popup-content { margin: 0; padding: 0; }
    .custom-marker { width: 36px; height: 36px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.25); display: flex; align-items: center; justify-content: center; font-size: 16px; }
    .popup-inner { padding: 14px 16px 16px; font-family: 'DM Sans', sans-serif; min-width: 250px; max-width: 300px; }
    .popup-click { padding: 16px; font-family: 'DM Sans', sans-serif; min-width: 230px; }
</style>
@endpush

@section('content')
<div class="pt-0 bg-[#F8FAFC]">
    {{-- Filter bar (FR-17, FR-18, FR-19 / SCRUM-50) --}}
    <div class="bg-white border-b border-slate-200/80 px-4 py-3 sticky top-20 z-40">
        <div class="max-w-6xl mx-auto flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-1">Filter Peta:</span>

            <input type="text" id="filter-q" placeholder="Cari judul / wilayah / tiket..."
                   class="text-xs rounded-xl px-3.5 py-2.5 bg-slate-100 border border-transparent focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0052CC]/25 focus:border-[#0052CC] w-44 sm:w-52 text-slate-800 placeholder-slate-400 transition-all">

            <select id="filter-wilayah" class="text-xs rounded-xl px-3.5 py-2.5 bg-slate-100 border border-transparent focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0052CC]/25 focus:border-[#0052CC] text-slate-700 transition-all">
                <option value="">Semua Wilayah</option>
                @foreach($wilayahs as $w)
                    <option value="{{ $w->nama }}">{{ $w->nama }}</option>
                @endforeach
            </select>

            <select id="filter-kategori" class="text-xs rounded-xl px-3.5 py-2.5 bg-slate-100 border border-transparent focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0052CC]/25 focus:border-[#0052CC] text-slate-700 transition-all">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $k)
                    <option value="{{ $k->id }}">{{ $k->ikon }} {{ $k->nama_kategori }}</option>
                @endforeach
            </select>

            <select id="filter-status" class="text-xs rounded-xl px-3.5 py-2.5 bg-slate-100 border border-transparent focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0052CC]/25 focus:border-[#0052CC] text-slate-700 transition-all">
                <option value="">Semua Status</option>
                <option value="diverifikasi">Terverifikasi</option>
                <option value="diproses">Sedang Diproses</option>
                <option value="selesai">Selesai</option>
            </select>

            <select id="filter-keparahan" class="text-xs rounded-xl px-3.5 py-2.5 bg-slate-100 border border-transparent focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0052CC]/25 focus:border-[#0052CC] text-slate-700 transition-all">
                <option value="">Semua Keparahan</option>
                <option value="rendah">Rendah</option>
                <option value="sedang">Sedang</option>
                <option value="tinggi">Tinggi</option>
            </select>

            <a href="{{ route('guest.laporan.create') }}"
               class="inline-flex items-center gap-1.5 text-xs px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-900 font-semibold transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Lapor Cepat</span>
            </a>

            @if(auth()->check() && auth()->user()->isAdminOrDinas())
                <div class="ml-auto flex items-center">
                    <span id="count-info" class="text-xs font-semibold bg-[#EBF3FF] text-[#0052CC] px-3 py-1 rounded-full">
                        {{ $ringkasan['total'] ?? 0 }} titik laporan
                    </span>
                </div>
            @endif
        </div>
    </div>

    {{-- Map container --}}
    <div class="relative isolate">
        <div id="map"></div>
        <div id="peta-pesan" role="status" aria-live="polite"
             class="hidden absolute top-4 left-1/2 -translate-x-1/2 z-[1000] pointer-events-none whitespace-nowrap text-xs font-semibold bg-white text-slate-700 border border-slate-200 shadow-lg px-4 py-2 rounded-full"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/kabupaten-bandung-map.js') }}"></script>
<script>
const kabupatenMap = KabupatenBandungMap.create('map', { zoom: 10, fitBoundary: true });
const map = kabupatenMap.map;
let mapBoundaryReady = false;

let markers = L.layerGroup().addTo(map);

@auth
const _isLoggedIn = true;
const _isWarga    = {{ auth()->user()->role === 'warga' ? 'true' : 'false' }};
const _createUrl  = '{{ auth()->user()->role === "warga" ? route("warga.laporan.create") : route("guest.laporan.create") }}';
@else
const _isLoggedIn = false;
const _isWarga    = false;
const _createUrl  = '{{ route("guest.laporan.create") }}';
@endauth

const _guestCreateUrl = '{{ route("guest.laporan.create") }}';
const _petaDataUrl    = '{{ route("peta.data") }}';

// Data laporan berasal dari isian publik, jadi semua teks diamankan sebelum dirangkai menjadi HTML.
function amankanTeks(laporan) {
    var peta = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    var aman = {};
    Object.keys(laporan).forEach(function(kunci) {
        var nilai = laporan[kunci];
        aman[kunci] = typeof nilai === 'string'
            ? nilai.replace(/[&<>"']/g, function(c) { return peta[c]; })
            : nilai;
    });
    return aman;
}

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
    if (level === 'rendah') return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-weight:600">Rendah</span>';
    if (level === 'sedang') return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#fffbeb;color:#d97706;border:1px solid #fde68a;font-weight:600">Sedang</span>';
    if (level === 'tinggi') return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;background:#fff1f2;color:#e11d48;border:1px solid #fecdd3;font-weight:600">Tinggi</span>';
    return '';
}

function statusBadge(status) {
    var s = 'background:#f8fafc;color:#475569;border:1px solid #e2e8f0';
    var text = 'Terverifikasi';
    if (status === 'diverifikasi') {
        s = 'background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe';
        text = 'Terverifikasi';
    } else if (status === 'diproses') {
        s = 'background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe';
        text = 'Sedang Diproses';
    } else if (status === 'selesai') {
        s = 'background:#ecfdf5;color:#059669;border:1px solid #a7f3d0';
        text = 'Selesai';
    }
    return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;' + s + '">' + text + '</span>';
}

function tampilkanPesan(pesan) {
    var el = document.getElementById('peta-pesan');
    el.textContent = pesan;
    el.classList.toggle('hidden', !pesan);
}

// Nomor urut permintaan, supaya balasan filter lama tidak menimpa hasil filter terbaru.
let urutanMuat = 0;

function loadMarkers() {
    var urutan = ++urutanMuat;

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
        .then(function(r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(function(data) {
            if (urutan !== urutanMuat) return;

            const wilayahData = data.filter(function(l) {
                return kabupatenMap.isAllowed([l.latitude, l.longitude]);
            });

            markers.clearLayers();
            tampilkanPesan(wilayahData.length ? '' : 'Tidak ada laporan yang cocok dengan filter');
            var countInfoEl = document.getElementById('count-info');
            if (countInfoEl) {
                countInfoEl.textContent = wilayahData.length
                    ? wilayahData.length + ' titik laporan'
                    : 'Tidak ada laporan yang cocok dengan filter';
            }

            wilayahData.forEach(function(laporan) {
                var l = amankanTeks(laporan);
                var icon = makeIcon(l.warna, l.ikon);

                var fotoHtml = l.foto
                    ? '<img src="' + l.foto + '" style="width:100%;height:120px;object-fit:cover;border-radius:10px;margin-bottom:10px" />'
                    : '';

                var tindakHtml = l.tindak_lanjut
                    ? '<div style="background:#f8fafc;border:1px solid #bfdbfe;border-radius:10px;padding:8px 10px;margin:8px 0"><p style="font-size:10px;font-weight:700;color:#0052cc;margin:0 0 3px 0;text-transform:uppercase">Tindak Lanjut Dinas</p><p style="font-size:11px;color:#334155;margin:0;line-height:1.5">' + l.tindak_lanjut + '</p></div>'
                    : '';

                var komentarHtml = l.komentar_count > 0
                    ? '<span style="font-size:11px;color:#64748b">' + l.komentar_count + ' komentar</span>'
                    : '<span style="font-size:11px;color:#94a3b8">0 komentar</span>';

                var reportTargetUrl = (_isLoggedIn && _isWarga) ? _createUrl : _guestCreateUrl;
                var buatLaporanBtn =
                    '<a href="' + reportTargetUrl + '?lat=' + l.latitude + '&lng=' + l.longitude + '" style="display:flex;align-items:center;justify-content:center;gap:5px;background:#fbbf24;color:#0f172a;padding:7px 14px;border-radius:10px;font-size:11px;font-weight:600;text-decoration:none;margin-top:6px">+ Lapor Cepat di Titik Ini</a>';

                var dinasHtml = l.dinas
                    ? '<div style="font-size:10px;color:#0052cc;background:#ebf3ff;padding:2px 8px;border-radius:999px;margin-top:4px;font-weight:600;display:inline-block">' + l.dinas + '</div>'
                    : '';

                var tiketHtml = l.kode_tiket
                    ? '<span style="font-size:10px;font-family:monospace;color:#64748b;background:#f1f5f9;padding:1px 6px;border-radius:4px;margin-left:4px">' + l.kode_tiket + '</span>'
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
                            '<p style="font-size:11px;color:#64748b;margin:0">Kec. ' + l.wilayah + tiketHtml + '</p>' +
                            dinasHtml +
                        '</div>' +
                        '<div style="display:flex;flex-direction:column;align-items:flex-end;gap:3px;flex-shrink:0">' +
                            statusBadge(l.status) +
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
                    '<a href="' + l.url + '" style="display:flex;align-items:center;justify-content:center;gap:6px;background:#0052cc;color:white;padding:8px 14px;border-radius:10px;font-size:12px;font-weight:600;text-decoration:none;margin-top:10px">' +
                        'Lihat Detail Laporan &#8594;' +
                    '</a>' +
                    buatLaporanBtn +
                    '</div>';

                var marker = L.marker([l.latitude, l.longitude], { icon: icon });
                marker.bindPopup(popup, { maxWidth: 310 });

                marker.on('click', function(ev) {
                    L.DomEvent.stopPropagation(ev);
                });

                marker.addTo(markers);
            });
        })
        .catch(function() {
            if (urutan !== urutanMuat) return;
            markers.clearLayers();
            tampilkanPesan('Gagal memuat data laporan. Coba muat ulang halaman.');
        });
}

map.on('click', function(e) {
    if (!kabupatenMap.isAllowed(e.latlng)) {
        L.popup({ maxWidth: 280 })
            .setLatLng(e.latlng)
            .setContent('<div class="popup-click"><strong style="font-size:13px;color:#be123c;display:block">Lokasi di luar Kabupaten Bandung</strong><p style="font-size:11px;color:#64748b;margin:6px 0 0;line-height:1.5">Silakan pilih titik yang masih berada di dalam batas wilayah Kabupaten Bandung.</p></div>')
            .openOn(map);
        return;
    }

    var lat = e.latlng.lat.toFixed(6);
    var lng = e.latlng.lng.toFixed(6);
    var targetUrl = (_isLoggedIn && _isWarga) ? _createUrl : _guestCreateUrl;

    var popupContent =
        '<div class="popup-click">' +
            '<div style="margin-bottom:8px">' +
                '<strong style="font-size:13px;color:#0f172a;display:block">Laporkan Masalah di Titik Ini</strong>' +
                '<span style="font-size:10px;color:#94a3b8">' + lat + ', ' + lng + '</span>' +
            '</div>' +
            '<p style="font-size:11px;color:#64748b;margin:0 0 12px 0;line-height:1.5">Temukan masalah fasilitas umum di lokasi ini? Kirim laporan cepat melalui Kabita.</p>' +
            '<a href="' + targetUrl + '?lat=' + lat + '&lng=' + lng + '" ' +
               'style="display:flex;align-items:center;justify-content:center;gap:6px;background:#fbbf24;color:#0f172a;padding:8px 14px;border-radius:10px;font-size:12px;font-weight:600;text-decoration:none">' +
               '+ Lapor Cepat di Titik Ini</a>' +
        '</div>';

    L.popup({ maxWidth: 280 })
        .setLatLng(e.latlng)
        .setContent(popupContent)
        .openOn(map);
});

let filterSearchTimer = null;
document.getElementById('filter-q').addEventListener('input', function() {
    clearTimeout(filterSearchTimer);
    filterSearchTimer = setTimeout(loadMarkers, 300);
});
document.getElementById('filter-q').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        clearTimeout(filterSearchTimer);
        loadMarkers();
    }
});
['filter-wilayah', 'filter-kategori', 'filter-status', 'filter-keparahan'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener('change', loadMarkers);
});
kabupatenMap.ready.then(function() {
    mapBoundaryReady = true;
    loadMarkers();
});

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
