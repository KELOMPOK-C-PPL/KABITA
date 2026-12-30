@extends('layouts.dashboard')

@section('title', 'Buat Laporan')
@section('page-title', 'Buat Laporan Baru')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" />
<style>
#picker-map { height: min(58vh, 620px); min-height: 380px; border-radius: 16px; overflow: hidden; }

/* Tom Select — disamakan ukuran & tampilannya dengan field Kategori KABITA */
.ts-wrapper {
    width: 100%;
    display: block;
    overflow: visible;
    padding: 0 !important;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
}
.ts-wrapper.single .ts-control {
    width: 100%;
    min-height: 46px;
    height: 46px;
    padding: 0.75rem 2.5rem 0.75rem 1rem;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    position: relative;
    overflow: hidden;
    border-radius: 0.75rem;
    background-color: #f1f5f9;
    background-image: none;
    border: 1px solid transparent;
    box-shadow: none;
    font-size: 0.875rem;
    line-height: 1.25rem;
    color: #1e293b;
    transition: all 0.15s ease;
    cursor: text;
}
.ts-wrapper.single .ts-control::after {
    content: '';
    position: absolute;
    right: 0.95rem;
    top: 50%;
    width: 0.45rem;
    height: 0.45rem;
    margin-top: 0;
    border-style: solid;
    border-width: 0 1.75px 1.75px 0;
    border-color: #475569;
    transform: translateY(-65%) rotate(45deg);
    transition: transform 0.15s ease;
    pointer-events: none;
}
.ts-wrapper.single.dropdown-active .ts-control::after {
    transform: translateY(-25%) rotate(-135deg);
}
.ts-wrapper.single.input-active .ts-control,
.ts-wrapper.single.focus .ts-control {
    background-color: #ffffff;
    border-color: #0052CC;
    box-shadow: 0 0 0 2px rgba(0, 82, 204, 0.25);
}
.ts-wrapper.has-error.single .ts-control {
    background-color: rgba(255, 241, 242, 0.5);
    border-color: #fda4af;
}
.ts-wrapper.has-error.single.input-active .ts-control,
.ts-wrapper.has-error.single.focus .ts-control {
    border-color: #f43f5e;
    box-shadow: 0 0 0 2px rgba(254, 205, 211, 0.9);
}
.ts-wrapper.single .ts-control > .item {
    margin: 0;
    padding: 0;
    line-height: 1.25rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
    color: #1e293b;
}
.ts-wrapper.single .ts-control > input {
    margin: 0 !important;
    padding: 0 !important;
    height: 1.25rem;
    line-height: 1.25rem;
    color: #1e293b;
    font-size: 0.875rem;
    align-self: center;
}
.ts-wrapper.single .ts-control > input::placeholder {
    color: #64748b;
    line-height: 1.25rem;
}
.ts-dropdown {
    width: 100%;
    left: 0;
    right: 0;
    margin-top: 0.375rem;
    border-radius: 0.75rem;
    border: 1px solid #e2e8f0;
    box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.1), 0 4px 10px -6px rgba(15, 23, 42, 0.06);
    background-color: #ffffff;
    font-size: 0.875rem;
    overflow: hidden;
    z-index: 1050;
}
.ts-dropdown .ts-dropdown-content {
    max-height: 220px;
}
.ts-dropdown .option {
    padding: 0.55rem 0.95rem;
    color: #334155;
    cursor: pointer;
}
.ts-dropdown .option.active,
.ts-dropdown .option:hover {
    background-color: #EBF3FF;
    color: #0052CC;
    font-weight: 500;
}
.ts-dropdown .option.selected {
    background-color: #0052CC;
    color: #ffffff;
}
.ts-dropdown .no-results {
    padding: 0.65rem 0.95rem;
    color: #64748b;
    font-size: 0.8125rem;
}
</style>
@endpush

@section('content')
<div class="w-full max-w-none">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 sm:p-7 lg:p-9 w-full">
        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 rounded-xl mb-6">
                <ul class="list-disc list-inside space-y-1 text-xs">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('warga.laporan.store') }}" enctype="multipart/form-data" class="space-y-5 w-full" id="form-laporan">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 lg:gap-8 [&>*]:min-w-0">
                <div class="space-y-5 min-w-0">
                    <x-form-input
                        name="judul"
                        label="Judul Laporan"
                        :required="true"
                        placeholder="Contoh: Aspal Rusak Berlubang Parah di Depan Puskesmas"
                    />

                    <x-form-select name="kategori_id" label="Kategori" :required="true">
                        <option value="">Pilih kategori...</option>
                        @foreach($kategoris as $k)
                            <option value="{{ $k->id }}" {{ old('kategori_id') == $k->id ? 'selected' : '' }}>
                                {{ $k->nama_kategori }} @if($k->dinas_terkait) — {{ $k->dinas_terkait }} @endif
                            </option>
                        @endforeach
                    </x-form-select>

                </div>

                <div class="space-y-5 min-w-0">
                    <x-form-select name="wilayah" label="Wilayah (Kecamatan)" :required="true">
                        <option value="">Pilih kecamatan...</option>
                        @foreach($kecamatan as $k)
                            <option value="{{ $k }}" {{ old('wilayah') === $k ? 'selected' : '' }}>{{ $k }}</option>
                        @endforeach
                    </x-form-select>
                    <x-form-input
                        name="alamat_detail"
                        label="Patokan / Alamat Detail (Opsional)"
                        placeholder="Contoh: Dekat SDN 1 Soreang / Jl. Raya Banjaran"
                    />

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Tingkat Keparahan <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-3 gap-3">
                            @foreach(['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $val => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="tingkat_keparahan" value="{{ $val }}" {{ old('tingkat_keparahan', 'sedang') === $val ? 'checked' : '' }} class="sr-only peer">
                                    <span class="block text-center px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-slate-700 peer-checked:border-[#0052CC] peer-checked:bg-[#EBF3FF] peer-checked:text-[#0052CC] peer-checked:font-semibold transition-all text-sm font-medium">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <x-form-textarea
                        name="deskripsi"
                        label="Deskripsi Kejadian"
                        :required="true"
                        rows="6"
                        minlength="15"
                        maxlength="2000"
                        placeholder="Jelaskan kondisi yang terjadi secara detail (minimal 15 karakter)..."
                    />
                </div>

                <div class="space-y-5 min-w-0">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Foto Bukti <span class="text-rose-500">*</span></label>
                        <input id="foto-bukti" type="file" name="foto" required accept="image/jpeg,image/png,image/jpg,image/webp"
                               aria-describedby="foto-bukti-help"
                               class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-[#EBF3FF] file:text-[#0052CC] hover:file:bg-blue-100">
                        <p id="foto-bukti-help" class="text-xs text-slate-400 mt-1">Wajib diisi · Maks. 5MB · JPG, PNG, WebP</p>
                        <div id="foto-bukti-preview" class="hidden mt-3 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <img id="foto-bukti-preview-image" src="" alt="Pratinjau foto bukti" class="h-16 w-16 rounded-lg object-cover border border-slate-200">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-slate-700">Foto siap diunggah</p>
                                <p id="foto-bukti-preview-name" class="text-xs text-slate-500 truncate"></p>
                            </div>
                            <button type="button" id="foto-bukti-reset" class="text-xs font-semibold text-rose-600 hover:text-rose-700">Hapus</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Pinpoint Lokasi di Peta <span class="text-rose-500">*</span></label>
                        <p class="text-xs text-slate-400 mb-2">Klik pada peta untuk menentukan titik kejadian</p>
                        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 mb-2">
                            Peta dibatasi hanya untuk Kabupaten Bandung. Pastikan kecamatan yang dipilih sesuai dengan titik pada peta.
                        </p>
                        <div id="picker-map" class="border border-slate-200"></div>
                        <div class="grid grid-cols-2 gap-3 mt-3">
                            <div>
                                <label class="text-xs text-slate-500">Latitude</label>
                                <input type="number" id="lat-display" name="latitude" step="any" readonly
                                       value="{{ old('latitude', $initLat) }}"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-100 text-sm text-slate-700 focus:outline-none">
                            </div>
                            <div>
                                <label class="text-xs text-slate-500">Longitude</label>
                                <input type="number" id="lng-display" name="longitude" step="any" readonly
                                       value="{{ old('longitude', $initLng) }}"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-100 text-sm text-slate-700 focus:outline-none">
                            </div>
                        </div>
                        <div id="wilayah-check-status" class="hidden mt-3 px-3.5 py-2.5 rounded-xl border text-xs font-medium flex items-start gap-2" role="status" aria-live="polite"></div>
                    </div>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <a href="{{ route('warga.laporan.index') }}" class="flex-1 py-3 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold text-center hover:bg-slate-50 transition-colors">
                    Batal
                </a>
                <button type="button" onclick="showKonfirmasiModal()" class="flex-1 py-3 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                    Kirim Laporan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi --}}
<div id="modal-konfirmasi" class="fixed inset-0 z-[9999] flex items-center justify-center hidden">
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" onclick="hideKonfirmasiModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 p-6 transform transition-all scale-95 opacity-0 border border-slate-100" id="modal-box">
        <div class="flex items-center justify-center w-14 h-14 mx-auto mb-4 rounded-full bg-[#EBF3FF] text-[#0052CC]">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h3 class="text-lg font-bold text-slate-900 text-center mb-1">Kirim Laporan?</h3>
        <p class="text-sm text-slate-500 text-center mb-6">Pastikan semua data yang Anda isi sudah benar sebelum mengirimkan laporan.</p>
        <div class="flex gap-3">
            <button type="button" onclick="hideKonfirmasiModal()" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition-colors">
                Periksa Lagi
            </button>
            <button type="button" onclick="submitLaporan()" class="flex-1 py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                Ya, Kirim
            </button>
        </div>
    </div>
</div>

{{-- Modal Peringatan Data Belum Lengkap --}}
<div id="modal-peringatan" class="fixed inset-0 z-[9999] flex items-center justify-center hidden">
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" onclick="hidePeringatanModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 p-6 transform transition-all scale-95 opacity-0 border border-slate-100" id="peringatan-box">
        <div class="flex items-center justify-center w-14 h-14 mx-auto mb-4 rounded-full bg-amber-50 text-amber-600">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <h3 class="text-lg font-bold text-slate-900 text-center mb-1">Data Belum Lengkap</h3>
        <p class="text-sm text-slate-500 text-center mb-4">Mohon lengkapi data yang masih kosong sebelum mengirim laporan:</p>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 mb-5">
            <ul id="list-peringatan" class="space-y-1.5 text-xs font-medium text-amber-900"></ul>
        </div>
        <button type="button" onclick="hidePeringatanModal()" class="w-full py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
            Lengkapi Data Sekarang
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/kabupaten-bandung-map.js') }}?v={{ filemtime(public_path('js/kabupaten-bandung-map.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
const wilayahSelectEl = document.getElementById('wilayah');
let wilayahTomSelect = null;
if (wilayahSelectEl && typeof TomSelect !== 'undefined') {
    wilayahTomSelect = new TomSelect(wilayahSelectEl, {
        create: false,
        allowEmptyOption: false,
        maxOptions: null,
        copyClassesToDropdown: false,
        placeholder: 'Pilih kecamatan...',
        sortField: { field: 'text', direction: 'asc' },
        render: {
            no_results: function (data, escape) {
                return '<div class="no-results">Kecamatan "' + escape(data.input) + '" tidak ditemukan</div>';
            }
        }
    });

    // Hapus class Tailwind yang disalin otomatis dari <select> ke wrapper agar tidak terjadi double bingkai/padding
    wilayahTomSelect.wrapper.classList.remove(
        'px-4', 'py-3', 'rounded-xl', 'bg-slate-100', 'bg-rose-50/50',
        'border', 'border-transparent', 'border-rose-300',
        'focus:outline-none', 'focus:ring-2', 'focus:bg-white',
        'focus:ring-[#0052CC]/25', 'focus:border-[#0052CC]',
        'focus:ring-rose-200', 'focus:border-rose-500'
    );

    const hasWilayahError = @json($errors->has('wilayah'));
    if (hasWilayahError) {
        wilayahTomSelect.wrapper.classList.add('has-error');
    }

    wilayahTomSelect.on('change', function (value) {
        if (value) {
            wilayahTomSelect.wrapper.classList.remove('has-error');
        }
        scheduleWilayahCheck();
    });
}

const fotoBuktiInput = document.getElementById('foto-bukti');
const fotoBuktiPreview = document.getElementById('foto-bukti-preview');
const fotoBuktiPreviewImage = document.getElementById('foto-bukti-preview-image');
const fotoBuktiPreviewName = document.getElementById('foto-bukti-preview-name');
const fotoBuktiReset = document.getElementById('foto-bukti-reset');
let fotoBuktiObjectUrl = null;

function resetFotoBuktiPreview() {
    if (fotoBuktiObjectUrl) {
        URL.revokeObjectURL(fotoBuktiObjectUrl);
        fotoBuktiObjectUrl = null;
    }

    if (fotoBuktiInput) fotoBuktiInput.value = '';
    if (fotoBuktiPreviewImage) fotoBuktiPreviewImage.removeAttribute('src');
    if (fotoBuktiPreviewName) fotoBuktiPreviewName.textContent = '';
    if (fotoBuktiPreview) fotoBuktiPreview.classList.add('hidden');
}

if (fotoBuktiInput) {
    fotoBuktiInput.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) {
            resetFotoBuktiPreview();
            return;
        }

        if (fotoBuktiObjectUrl) URL.revokeObjectURL(fotoBuktiObjectUrl);
        fotoBuktiObjectUrl = URL.createObjectURL(file);
        fotoBuktiPreviewImage.src = fotoBuktiObjectUrl;
        fotoBuktiPreviewName.textContent = file.name;
        fotoBuktiPreview.classList.remove('hidden');
    });
}

if (fotoBuktiReset) {
    fotoBuktiReset.addEventListener('click', resetFotoBuktiPreview);
}

const kabupatenMap = KabupatenBandungMap.create('picker-map', { zoom: 10 });
const map = kabupatenMap.map;
let marker = null;

const cekWilayahUrl = @json(route('warga.laporan.cek-wilayah'));
const wilayahStatusEl = document.getElementById('wilayah-check-status');
let wilayahCheckState = 'idle'; // idle | loading | valid | invalid
let wilayahCheckMessage = '';
let wilayahCheckTimer = null;
let wilayahCheckSeq = 0;
let wilayahCheckController = null;

function renderWilayahStatus(tone, message) {
    if (!wilayahStatusEl) return;

    const styles = {
        loading: 'bg-slate-50 border-slate-200 text-slate-600',
        valid: 'bg-emerald-50 border-emerald-200 text-emerald-700',
        mismatch: 'bg-rose-50 border-rose-200 text-rose-700',
        warning: 'bg-amber-50 border-amber-200 text-amber-800',
    };

    wilayahStatusEl.className = 'mt-3 px-3.5 py-2.5 rounded-xl border text-xs font-medium flex items-start gap-2 ' + (styles[tone] || styles.warning);
    wilayahStatusEl.textContent = message;
}

function resetWilayahStatus() {
    wilayahCheckState = 'idle';
    wilayahCheckMessage = '';
    if (wilayahStatusEl) {
        wilayahStatusEl.className = 'hidden mt-3 px-3.5 py-2.5 rounded-xl border text-xs font-medium flex items-start gap-2';
        wilayahStatusEl.textContent = '';
    }
}

function scheduleWilayahCheck() {
    if (wilayahCheckTimer) {
        clearTimeout(wilayahCheckTimer);
    }

    const wilayahVal = wilayahSelectEl ? wilayahSelectEl.value.trim() : '';
    const latVal = document.getElementById('lat-display').value.trim();
    const lngVal = document.getElementById('lng-display').value.trim();

    if (!wilayahVal || !latVal || !lngVal) {
        resetWilayahStatus();
        return;
    }

    wilayahCheckState = 'loading';
    wilayahCheckMessage = 'Memeriksa kesesuaian kecamatan dengan titik peta...';
    renderWilayahStatus('loading', wilayahCheckMessage);

    wilayahCheckTimer = setTimeout(() => {
        runWilayahCheck(wilayahVal, latVal, lngVal);
    }, 350);
}

async function runWilayahCheck(wilayahVal, latVal, lngVal) {
    const reqId = ++wilayahCheckSeq;
    if (wilayahCheckController) {
        wilayahCheckController.abort();
    }
    wilayahCheckController = new AbortController();
    const params = new URLSearchParams({
        wilayah: wilayahVal,
        lat: latVal,
        lng: lngVal,
    });

    try {
        const res = await fetch(`${cekWilayahUrl}?${params.toString()}`, {
            headers: { 'Accept': 'application/json' },
            signal: wilayahCheckController.signal,
        });
        const data = await res.json();

        if (reqId !== wilayahCheckSeq) return;

        if (!res.ok) {
            wilayahCheckState = 'invalid';
            wilayahCheckMessage = data.message || 'Lokasi belum dapat diverifikasi. Silakan coba lagi.';
            renderWilayahStatus('warning', wilayahCheckMessage);
            return;
        }

        if (data.valid) {
            wilayahCheckState = 'valid';
            wilayahCheckMessage = data.message;
            renderWilayahStatus('valid', wilayahCheckMessage);
            if (wilayahTomSelect) wilayahTomSelect.wrapper.classList.remove('has-error');
        } else {
            wilayahCheckState = 'invalid';
            wilayahCheckMessage = data.message || 'Lokasi belum dapat diverifikasi.';
            const tone = data.status === 'mismatch' ? 'mismatch' : 'warning';
            renderWilayahStatus(tone, wilayahCheckMessage);
            if (data.status === 'mismatch' && wilayahTomSelect) {
                wilayahTomSelect.wrapper.classList.add('has-error');
            }
        }
    } catch (err) {
        if (reqId !== wilayahCheckSeq) return;
        if (err.name === 'AbortError') return;
        wilayahCheckState = 'invalid';
        wilayahCheckMessage = 'Lokasi belum dapat diverifikasi karena koneksi ke server gagal. Silakan coba lagi.';
        renderWilayahStatus('warning', wilayahCheckMessage);
    } finally {
        if (reqId === wilayahCheckSeq) {
            wilayahCheckController = null;
        }
    }
}

const initLat = {{ old('latitude', $initLat ?? 0) ?: 0 }};
const initLng = {{ old('longitude', $initLng ?? 0) ?: 0 }};

kabupatenMap.ready.then(function(result) {
    if (result.status === 'fallback') {
        renderWilayahStatus('warning', 'Batas detail Kabupaten Bandung sedang tidak tersedia. Peta memakai batas keselamatan dan tetap membatasi area Bandung.');
    }

    if (initLat && initLng && kabupatenMap.isAllowed([initLat, initLng])) {
        marker = L.marker([initLat, initLng]).addTo(map);
        map.setView([initLat, initLng], 16);
        document.getElementById('lat-display').value = initLat;
        document.getElementById('lng-display').value = initLng;
        if (typeof KabupatenBandungMap.resolveLocation === 'function') {
            KabupatenBandungMap.resolveLocation(initLat, initLng, {
                wilayahSelect: wilayahSelectEl,
                alamatInput: document.querySelector('input[name="alamat_detail"]'),
                tomSelect: wilayahTomSelect,
            }).then(function() {
                scheduleWilayahCheck();
            });
        } else {
            scheduleWilayahCheck();
        }
    } else if (initLat && initLng) {
        document.getElementById('lat-display').value = '';
        document.getElementById('lng-display').value = '';
        renderWilayahStatus('warning', kabupatenMap.rejectMessage());
    }
});

map.on('click', e => {
    if (!kabupatenMap.isAllowed(e.latlng)) {
        renderWilayahStatus('warning', kabupatenMap.rejectMessage());
        return;
    }

    if (marker) map.removeLayer(marker);
    marker = L.marker(e.latlng).addTo(map);
    document.getElementById('lat-display').value = e.latlng.lat.toFixed(6);
    document.getElementById('lng-display').value = e.latlng.lng.toFixed(6);
    if (typeof KabupatenBandungMap.resolveLocation === 'function') {
        KabupatenBandungMap.resolveLocation(e.latlng.lat, e.latlng.lng, {
            wilayahSelect: wilayahSelectEl,
            alamatInput: document.querySelector('input[name="alamat_detail"]'),
            tomSelect: wilayahTomSelect,
        }).then(function() {
            scheduleWilayahCheck();
        });
    } else {
        scheduleWilayahCheck();
    }
});

function showKonfirmasiModal() {
    const errors = validateForm();
    if (errors.length > 0) {
        showPeringatanModal(errors);
        return;
    }
    const modal = document.getElementById('modal-konfirmasi');
    const box   = document.getElementById('modal-box');
    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        box.classList.remove('scale-95', 'opacity-0');
        box.classList.add('scale-100', 'opacity-100');
    });
}

function hideKonfirmasiModal() {
    const modal = document.getElementById('modal-konfirmasi');
    const box   = document.getElementById('modal-box');
    box.classList.remove('scale-100', 'opacity-100');
    box.classList.add('scale-95', 'opacity-0');
    setTimeout(() => modal.classList.add('hidden'), 200);
}

let firstInvalidElement = null;

function validateForm() {
    const errors = [];
    const form = document.getElementById('form-laporan');
    const judul = form.querySelector('[name="judul"]');
    const kategori = form.querySelector('[name="kategori_id"]');
    const wilayah = form.querySelector('[name="wilayah"]');
    const deskripsi = form.querySelector('[name="deskripsi"]');
    const lat = document.getElementById('lat-display');
    const lng = document.getElementById('lng-display');

    if (!judul || !judul.value.trim()) {
        errors.push({ element: judul, message: 'Judul laporan belum diisi' });
    }
    if (!kategori || !kategori.value) {
        errors.push({ element: kategori, message: 'Kategori laporan belum dipilih' });
    }
    if (!wilayah || !wilayah.value) {
        errors.push({ element: wilayah, message: 'Wilayah (Kecamatan) belum dipilih' });
    }
    if (!deskripsi || !deskripsi.value.trim()) {
        errors.push({ element: deskripsi, message: 'Deskripsi kejadian belum diisi' });
    } else if (deskripsi.value.trim().length < 15) {
        errors.push({ element: deskripsi, message: `Deskripsi minimal 15 karakter (saat ini ${deskripsi.value.trim().length})` });
    }
    if (!lat || !lat.value || !lng || !lng.value) {
        errors.push({ element: document.getElementById('picker-map'), message: 'Titik lokasi kejadian pada peta belum ditentukan' });
    } else if (wilayah && wilayah.value) {
        if (wilayahCheckState === 'loading') {
            errors.push({ element: document.getElementById('picker-map'), message: 'Verifikasi kesesuaian kecamatan dengan titik peta masih berlangsung, mohon tunggu sebentar' });
        } else if (wilayahCheckState !== 'valid') {
            errors.push({ element: wilayah, message: wilayahCheckMessage || 'Kecamatan yang dipilih belum terverifikasi sesuai dengan titik lokasi pada peta' });
        }
    }

    return errors;
}

function showPeringatanModal(errors) {
    const list = document.getElementById('list-peringatan');
    list.innerHTML = '';
    firstInvalidElement = errors[0].element;
    errors.forEach(err => {
        const li = document.createElement('li');
        li.textContent = '• ' + err.message;
        list.appendChild(li);
    });
    const modal = document.getElementById('modal-peringatan');
    const box   = document.getElementById('peringatan-box');
    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        box.classList.remove('scale-95', 'opacity-0');
        box.classList.add('scale-100', 'opacity-100');
    });
}

function hidePeringatanModal() {
    const modal = document.getElementById('modal-peringatan');
    const box   = document.getElementById('peringatan-box');
    box.classList.remove('scale-100', 'opacity-100');
    box.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
        if (firstInvalidElement) {
            const scrollTarget = firstInvalidElement.tomselect ? firstInvalidElement.tomselect.wrapper : firstInvalidElement;
            scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (firstInvalidElement.tomselect) {
                firstInvalidElement.tomselect.focus();
            } else {
                firstInvalidElement.focus();
            }
        }
    }, 200);
}

function submitLaporan() {
    document.getElementById('form-laporan').submit();
}
</script>
@endpush
