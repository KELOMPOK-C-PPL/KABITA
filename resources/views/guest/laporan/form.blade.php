@extends('layouts.app')

@section('title', 'Lapor Cepat')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<div class="bg-[#F8FAFC] min-h-screen py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl mx-auto">
        {{-- Header --}}
        <div class="mb-6 text-center sm:text-left">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EBF3FF] text-[#0052CC] text-xs font-semibold mb-3">
                Lapor Cepat Tanpa Login
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Laporkan Masalah Wilayah
            </h1>
            <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                Sampaikan pengaduan fasilitas umum atau kondisi lingkungan di Kabupaten Bandung. Anda akan langsung mendapatkan kode tiket laporan.
            </p>
        </div>

        {{-- Main Card --}}
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-5 sm:p-8">
            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 rounded-xl mb-6">
                    <p class="font-semibold mb-1">Mohon periksa kembali isian Anda:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('guest.laporan.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                {{-- 1. Kategori Masalah --}}
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        Kategori Masalah <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        @foreach($kategoris as $k)
                            <label class="cursor-pointer">
                                <input type="radio"
                                       name="kategori_id"
                                       value="{{ $k->id }}"
                                       data-dinas="{{ $k->dinas_terkait ?? '' }}"
                                       {{ old('kategori_id') == $k->id ? 'checked' : '' }}
                                       class="sr-only peer kategori-radio"
                                       required>
                                <div class="flex items-center gap-2 px-3.5 py-3 rounded-xl border border-slate-200 bg-slate-50/70 text-slate-700 text-xs sm:text-sm font-medium transition-all peer-checked:border-[#0052CC] peer-checked:bg-[#EBF3FF] peer-checked:text-[#0052CC] peer-checked:font-semibold hover:border-slate-300">
                                    @if($k->ikon)
                                        <span class="text-base leading-none flex-shrink-0">{{ $k->ikon }}</span>
                                    @endif
                                    <span class="truncate">{{ $k->nama_kategori }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <div id="dinas-banner" class="hidden mt-2.5 px-3.5 py-2.5 rounded-xl bg-[#EBF3FF] border border-blue-200/70 text-xs text-[#0052CC] font-medium flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span>Akan diteruskan ke: <strong id="dinas-nama"></strong></span>
                    </div>
                    @error('kategori_id')
                        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 2. Judul Laporan --}}
                <x-form-input
                    name="judul"
                    label="Judul Laporan"
                    :required="true"
                    placeholder="Contoh: Jalan berlubang di depan Pasar Soreang"
                />

                {{-- 3. Deskripsi Kejadian --}}
                <x-form-textarea
                    name="deskripsi"
                    label="Deskripsi Kejadian"
                    :required="true"
                    rows="4"
                    placeholder="Jelaskan kondisi yang terjadi secara singkat dan jelas (minimal 10 karakter)..."
                />

                {{-- 4. Wilayah & Alamat Detail --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form-select name="wilayah" label="Wilayah (Kecamatan)" :required="true">
                        <option value="">Pilih kecamatan...</option>
                        @foreach($kecamatan as $w)
                            <option value="{{ $w }}" {{ old('wilayah') === $w ? 'selected' : '' }}>{{ $w }}</option>
                        @endforeach
                    </x-form-select>

                    <x-form-input
                        name="alamat_detail"
                        label="Patokan / Alamat Detail (Opsional)"
                        placeholder="Contoh: Dekat SDN 1 / Pertigaan Jl. Raya"
                    />
                </div>

                {{-- 5. Titik Lokasi (Peta Leaflet + GPS) --}}
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="block text-sm font-semibold text-slate-700">
                            Titik Lokasi Kejadian <span class="text-rose-500">*</span>
                        </label>
                        <button type="button"
                                id="btn-gps"
                                onclick="deteksiLokasi()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#EBF3FF] hover:bg-blue-100 text-[#0052CC] text-xs font-semibold transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span id="gps-text">Gunakan Lokasi Saya</span>
                        </button>
                    </div>
                    <p id="area-map-status" class="text-xs text-blue-700 bg-blue-50 border border-blue-100 rounded-lg px-3 py-2 mb-2">Peta dibatasi hanya di wilayah Kabupaten Bandung. Klik peta untuk menandai titik lokasi kejadian.</p>
                    <div id="guest-map" class="h-[220px] sm:h-[260px] rounded-2xl border border-slate-200 overflow-hidden z-0"></div>
                    <div class="grid grid-cols-2 gap-3 mt-2.5">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Latitude</label>
                            <input type="number" step="any" id="lat-input" name="latitude" readonly
                                   value="{{ old('latitude', $initLat) }}"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-100 text-xs text-slate-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Longitude</label>
                            <input type="number" step="any" id="lng-input" name="longitude" readonly
                                   value="{{ old('longitude', $initLng) }}"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-100 text-xs text-slate-600 focus:outline-none">
                        </div>
                    </div>
                </div>

                {{-- 6. Upload Foto Bukti --}}
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Foto Bukti <span class="text-rose-500">*</span></label>
                    <label for="foto-input"
                           class="relative flex flex-col items-center justify-center border-2 border-dashed {{ $errors->has('foto') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200 bg-slate-50' }} hover:border-[#0052CC]/50 rounded-2xl p-5 cursor-pointer transition-colors text-center">
                        <svg class="w-8 h-8 text-slate-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-sm font-medium text-slate-700">Pilih atau unggah foto kondisi lapangan</span>
                        <span class="text-xs text-slate-400 mt-0.5">Wajib diisi · Format JPG, PNG, WebP · Maksimal 5MB</span>
                        <input id="foto-input" type="file" name="foto" required accept="image/jpeg,image/png,image/jpg,image/webp" class="sr-only" onchange="previewFoto(this)">
                    </label>
                    <div id="foto-preview-box" class="hidden mt-3">
                        <img id="foto-preview" src="" alt="Preview Foto" class="max-h-48 rounded-2xl border border-slate-200 object-cover">
                    </div>
                    @error('foto')
                        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 7. Tingkat Keparahan --}}
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Tingkat Keparahan</label>
                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach(['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $val => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="tingkat_keparahan" value="{{ $val }}"
                                       {{ old('tingkat_keparahan', 'sedang') === $val ? 'checked' : '' }}
                                       class="sr-only peer">
                                <div class="text-center px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-sm font-medium text-slate-700 transition-all peer-checked:border-[#0052CC] peer-checked:bg-[#EBF3FF] peer-checked:text-[#0052CC] peer-checked:font-semibold">
                                    {{ $label }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- 8. Identitas Pelapor (Opsional) --}}
                <div class="pt-4 border-t border-slate-100">
                    <p class="text-sm font-semibold text-slate-800 mb-1">Identitas Pelapor (Opsional)</p>
                    <p class="text-xs text-slate-500 mb-4">Diisi jika Anda bersedia dihubungi petugas untuk konfirmasi lokasi. Kontak tidak ditampilkan ke publik.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form-input
                            name="nama_pelapor"
                            label="Nama Anda"
                            placeholder="Contoh: Budi Santoso"
                        />
                        <x-form-input
                            name="kontak_pelapor"
                            label="No. HP / WhatsApp / Email"
                            placeholder="Contoh: 08123456789"
                        />
                    </div>
                </div>

                {{-- 9. Submit --}}
                <button type="submit"
                        class="w-full py-3.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-[#0052CC]/30">
                    Kirim Laporan Sekarang
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/kabupaten-bandung-map.js') }}?v={{ filemtime(public_path('js/kabupaten-bandung-map.js')) }}"></script>
<script>
const initLat = {{ old('latitude', $initLat) }};
const initLng = {{ old('longitude', $initLng) }};

const kabupatenMap = KabupatenBandungMap.create('guest-map', { zoom: 10, skipTiles: true });
const map = kabupatenMap.map;
let marker = null;
let lastValidPoint = KabupatenBandungMap.CENTER;

function setMapStatus(message, isError) {
    const status = document.getElementById('area-map-status');
    if (!status) return;
    status.textContent = message;
    status.className = isError
        ? 'text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 mb-2'
        : 'text-xs text-blue-700 bg-blue-50 border border-blue-100 rounded-lg px-3 py-2 mb-2';
}
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OSM' }).addTo(map);

function setPoint(lat, lng) {
    if (!kabupatenMap.isAllowed([lat, lng])) {
        setMapStatus(kabupatenMap.rejectMessage(), true);
        return false;
    }

    if (!marker) {
        marker = L.marker([lat, lng]).addTo(map);
    } else {
        marker.setLatLng([lat, lng]);
    }
    lastValidPoint = [lat, lng];
    document.getElementById('lat-input').value = Number(lat).toFixed(6);
    document.getElementById('lng-input').value = Number(lng).toFixed(6);
    setMapStatus('Peta dibatasi hanya di wilayah Kabupaten Bandung.', false);
    if (typeof KabupatenBandungMap.resolveLocation === 'function') {
        KabupatenBandungMap.resolveLocation(lat, lng, {
            wilayahSelect: document.querySelector('select[name="wilayah"]'),
            alamatInput: document.querySelector('input[name="alamat_detail"]'),
        });
    }
    return true;
}

map.on('click', function(e) {
    setPoint(e.latlng.lat, e.latlng.lng);
});

kabupatenMap.ready.then(function(result) {
    if (!setPoint(initLat, initLng)) {
        document.getElementById('lat-input').value = '';
        document.getElementById('lng-input').value = '';
        map.setView(KabupatenBandungMap.CENTER, 10);
    }
    if (result.status === 'fallback') {
        setMapStatus('Batas detail sedang tidak tersedia. Peta memakai batas keselamatan Kabupaten Bandung.', false);
    }
});

function deteksiLokasi() {
    const gpsText = document.getElementById('gps-text');
    if (!navigator.geolocation) {
        alert('Browser Anda tidak mendukung deteksi lokasi GPS.');
        return;
    }
    gpsText.textContent = 'Mendeteksi...';
    navigator.geolocation.getCurrentPosition(
        function(pos) {
            if (setPoint(pos.coords.latitude, pos.coords.longitude)) {
                map.setView([pos.coords.latitude, pos.coords.longitude], 16);
                gpsText.textContent = 'Lokasi Ditemukan';
            } else {
                gpsText.textContent = 'Gunakan Lokasi Saya';
                alert('Lokasi GPS berada di luar Kabupaten Bandung. Silakan pilih titik di dalam wilayah Kabupaten Bandung.');
            }
        },
        function() {
            gpsText.textContent = 'Gunakan Lokasi Saya';
            alert('Tidak dapat mengakses lokasi GPS. Silakan tandai manual pada peta.');
        }
    );
}

function previewFoto(input) {
    const box = document.getElementById('foto-preview-box');
    const img = document.getElementById('foto-preview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            box.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.querySelectorAll('.kategori-radio').forEach(function(radio) {
    radio.addEventListener('change', function() {
        const dinas = this.dataset.dinas;
        const banner = document.getElementById('dinas-banner');
        const nama = document.getElementById('dinas-nama');
        if (dinas) {
            nama.textContent = dinas;
            banner.classList.remove('hidden');
        } else {
            banner.classList.add('hidden');
        }
    });
    if (radio.checked && radio.dataset.dinas) {
        document.getElementById('dinas-nama').textContent = radio.dataset.dinas;
        document.getElementById('dinas-banner').classList.remove('hidden');
    }
});
</script>
@endpush
