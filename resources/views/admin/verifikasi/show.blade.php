@extends('layouts.dashboard')

@section('title', 'Kelola & Detail Laporan')
@section('page-title', 'Detail & Penanganan Laporan')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>#mini-map { height: 240px; border-radius: 12px; }</style>
@endpush

@section('content')
<div class="max-w-6xl space-y-6">
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-3 rounded-xl">
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri: Detail Laporan --}}
        <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            @if($laporan->foto)
                <div class="bg-slate-900 border-b border-slate-100 flex items-center justify-center max-h-[380px] overflow-hidden">
                    <img src="{{ asset('storage/' . $laporan->foto) }}" alt="Foto Laporan" class="w-full max-h-[380px] object-contain"
                         onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'p-8 text-center text-slate-400 text-sm\'>Foto laporan tidak dapat dimuat atau berkas tidak ditemukan di server.</div>';">
                </div>
            @endif

            <div class="p-5 sm:p-7">
                {{-- Header info --}}
                <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            @if($laporan->kode_tiket)
                                <span class="font-mono text-xs px-2.5 py-1 rounded-full bg-[#EBF3FF] text-[#0052CC] font-semibold">
                                    {{ $laporan->kode_tiket }}
                                </span>
                            @endif
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ $laporan->kategori?->ikon }} {{ $laporan->kategori?->nama_kategori ?? 'Umum' }} · {{ $laporan->wilayah }}
                            </span>
                            @if($laporan->kategori?->dinas_terkait)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#0052CC] border border-blue-200">
                                    {{ $laporan->kategori->dinas_terkait }}
                                </span>
                            @endif
                        </div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">{{ $laporan->judul ?? 'Laporan Masalah #' . $laporan->id }}</h1>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1.5">
                            <span>Dilaporkan oleh <strong class="text-slate-700">{{ $laporan->nama_pelapor_display }}</strong></span>
                            @if($laporan->isGuestReport())
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Tamu</span>
                                @if($laporan->kontak_pelapor)
                                    <span>({{ $laporan->kontak_pelapor }})</span>
                                @endif
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#0052CC] border border-blue-200">Warga</span>
                                @if($laporan->user?->email)
                                    <span>({{ $laporan->user->email }})</span>
                                @endif
                            @endif
                            <span>· {{ $laporan->created_at->format('d M Y, H:i') }} WIB</span>
                        </div>
                        @if($laporan->alamat_detail)
                            <p class="text-xs text-slate-600 mt-1">Alamat/Patokan: {{ $laporan->alamat_detail }}</p>
                        @endif
                    </div>

                    <div class="flex flex-col items-end gap-1.5">
                        <x-status-badge :status="$laporan->status" />
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border
                            {{ $laporan->tingkat_keparahan === 'tinggi' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($laporan->tingkat_keparahan === 'sedang' ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200') }}">
                            Keparahan: {{ ucfirst($laporan->tingkat_keparahan) }}
                        </span>
                    </div>
                </div>

                {{-- Deskripsi Masalah --}}
                <div class="bg-slate-50 rounded-xl p-4 mb-6 border border-slate-100">
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Deskripsi Kejadian</h3>
                    <p class="text-slate-800 text-sm leading-relaxed whitespace-pre-line">{{ $laporan->deskripsi }}</p>
                </div>

                {{-- Peta Lokasi Kejadian --}}
                <div class="mb-6">
                    <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">
                        Koordinat Lokasi: {{ $laporan->latitude }}, {{ $laporan->longitude }}
                    </h3>
                    <div id="mini-map" class="border border-slate-200"></div>
                </div>

                {{-- Catatan Tindak Lanjut Saat Ini --}}
                @if($laporan->tindak_lanjut || ($laporan->verifikasi && $laporan->verifikasi->alasan_penolakan))
                    <div class="p-4 rounded-2xl bg-[#EBF3FF] border border-blue-200">
                        <h3 class="text-xs font-bold text-[#0052CC] uppercase tracking-wider mb-1.5">Catatan Tindak Lanjut</h3>
                        <p class="text-sm text-slate-800 leading-relaxed">
                            {{ $laporan->tindak_lanjut ?? $laporan->verifikasi->alasan_penolakan }}
                        </p>
                        @if($laporan->isSelesai() && $laporan->tanggal_selesai)
                            <div class="mt-2 text-xs text-emerald-700 font-semibold">
                                Penanganan dinyatakan selesai pada: {{ $laporan->tanggal_selesai->format('d M Y, H:i') }} WIB
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: Panel Aksi Verifikasi & Update Status --}}
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 sm:p-6">
                <h3 class="text-base font-bold text-slate-900 mb-1">Panel Penanganan Laporan</h3>
                <p class="text-xs text-slate-500 mb-5">Perbarui status penanganan laporan. Jika status ditolak, alasan penolakan wajib diisi.</p>

                <form method="POST" action="{{ route('admin.laporan.update-status', $laporan) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="status-select" class="block text-xs font-semibold text-slate-700 mb-1.5">Status Penanganan <span class="text-rose-500">*</span></label>
                        <select id="status-select" name="status" required
                                onchange="toggleRejectionRequirement()"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-sm text-slate-800 focus:outline-none">
                            <option value="pending" {{ $laporan->status == 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                            <option value="diverifikasi" {{ $laporan->status == 'diverifikasi' ? 'selected' : '' }}>Terverifikasi (Disetujui)</option>
                            <option value="diproses" {{ $laporan->status == 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                            <option value="selesai" {{ $laporan->status == 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak" {{ $laporan->status == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>

                    <div>
                        <label for="tindak-lanjut-input" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Catatan Tindak Lanjut / Alasan Penolakan
                            <span id="alasan-required-star" class="text-rose-500 {{ $laporan->status === 'ditolak' ? '' : 'hidden' }}">*</span>
                        </label>
                        <textarea id="tindak-lanjut-input" name="tindak_lanjut" rows="4"
                                  {{ $laporan->status === 'ditolak' ? 'required' : '' }}
                                  class="w-full px-4 py-3 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-sm text-slate-800 focus:outline-none"
                                  placeholder="Tulis catatan verifikasi, tindak lanjut, atau alasan penolakan...">{{ old('tindak_lanjut', $laporan->tindak_lanjut) }}</textarea>
                        <p id="alasan-hint" class="text-[11px] text-rose-600 mt-1 {{ $laporan->status === 'ditolak' ? '' : 'hidden' }}">
                            Alasan penolakan wajib diisi apabila laporan ditolak.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5 pt-2">
                        <button type="submit" name="redirect_to" value="{{ route('admin.laporan.show', $laporan) }}"
                                class="w-full py-2.5 px-4 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                            Simpan Perubahan Status
                        </button>
                        <button type="submit" name="redirect_to" value="{{ route('admin.laporan.index') }}"
                                class="w-full py-2.5 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors">
                            Simpan &amp; Kembali ke Daftar
                        </button>
                    </div>
                </form>

                @if($laporan->status === 'pending')
                    <div class="mt-5 pt-5 border-t border-slate-100">
                        <p class="text-xs font-semibold text-slate-500 mb-2.5">Aksi Cepat Verifikasi</p>
                        <form method="POST" action="{{ route('admin.laporan.approve', $laporan) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                                Setujui &amp; Verifikasi Sekarang
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="flex items-center gap-4">
        <a href="{{ route('admin.laporan.index') }}" class="text-xs font-medium text-slate-500 hover:text-[#0052CC] transition-colors">
            ← Kembali ke Semua Laporan
        </a>
        <span class="text-slate-300">•</span>
        <a href="{{ route('admin.antrian') }}" class="text-xs font-medium text-slate-500 hover:text-[#0052CC] transition-colors">
            Antrean Verifikasi Pending
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('mini-map').setView([{{ $laporan->latitude }}, {{ $laporan->longitude }}], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'OSM'}).addTo(map);
L.circleMarker([{{ $laporan->latitude }}, {{ $laporan->longitude }}], {
    radius: 10, fillColor: '{{ $laporan->kategori?->warna ?? '#0052CC' }}', color: 'white', weight: 3, fillOpacity: 0.9
}).addTo(map);

function toggleRejectionRequirement() {
    const status = document.getElementById('status-select').value;
    const textarea = document.getElementById('tindak-lanjut-input');
    const star = document.getElementById('alasan-required-star');
    const hint = document.getElementById('alasan-hint');

    if (status === 'ditolak') {
        textarea.setAttribute('required', 'required');
        star.classList.remove('hidden');
        hint.classList.remove('hidden');
    } else {
        textarea.removeAttribute('required');
        star.classList.add('hidden');
        hint.classList.add('hidden');
    }
}
</script>
@endpush
