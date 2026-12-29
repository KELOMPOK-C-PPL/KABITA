@extends('layouts.app')

@section('title', 'Lacak Status Laporan')

@push('styles')
@if(isset($laporan))
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endif
@endpush

@section('content')
<div class="bg-[#F8FAFC] min-h-screen py-6 sm:py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto space-y-5">
        {{-- Header & Search Bar --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        Lacak Status Laporan
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                        Masukkan kode tiket laporan (contoh: <span class="font-mono font-semibold text-slate-700">KBT-2026XXXX</span>) untuk memantau perkembangan penanganan.
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('guest.laporan.lacak') }}" class="flex flex-col sm:flex-row gap-2.5">
                <input type="text"
                       name="kode"
                       value="{{ old('kode', $kode ?? request('kode')) }}"
                       required
                       placeholder="Masukkan kode tiket (contoh: KBT-2026ABCD)"
                       class="flex-1 px-4 py-2.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-sm font-mono uppercase text-slate-800 placeholder-slate-400 focus:outline-none">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors whitespace-nowrap">
                    Lacak Laporan
                </button>
            </form>
        </div>

        @if(session('error'))
            <div class="bg-white rounded-2xl border border-rose-200 shadow-xs p-6 text-center">
                <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h2 class="text-base font-bold text-slate-900">Tiket Tidak Ditemukan</h2>
                <p class="text-sm text-slate-500 mt-1">{{ session('error') }}</p>
            </div>
        @elseif(isset($laporan))
<div data-live-laporan class="contents">
            {{-- Card Status Utama --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                @if($laporan->foto)
                    <div class="bg-slate-900 border-b border-slate-100 flex items-center justify-center max-h-72 overflow-hidden">
                        <img src="{{ asset('storage/' . $laporan->foto) }}" alt="Foto Bukti Laporan" class="w-full max-h-72 object-contain"
                             onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'p-6 text-center text-slate-400 text-xs\'>Foto bukti laporan tidak tersedia di server.</div>';">
                    </div>
                @endif

                <div class="p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="font-mono text-xs px-2.5 py-0.5 rounded-full bg-[#EBF3FF] text-[#0052CC] font-semibold">
                                    {{ $laporan->kode_tiket }}
                                </span>
                                <span class="text-xs px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                                    {{ $laporan->kategori?->ikon }} {{ $laporan->kategori?->nama_kategori ?? 'Umum' }}
                                </span>
                                @if($laporan->kategori?->dinas_terkait)
                                    <span class="text-xs px-2.5 py-0.5 rounded-full bg-blue-50 text-[#0052CC] font-semibold border border-blue-100">
                                        {{ $laporan->kategori->dinas_terkait }}
                                    </span>
                                @endif
                            </div>
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">{{ $laporan->judul ?? 'Laporan Masalah #' . $laporan->id }}</h2>
                            <p class="text-xs text-slate-500 mt-1">
                                Kec. {{ $laporan->wilayah }}
                                @if($laporan->alamat_detail) · {{ $laporan->alamat_detail }} @endif
                                · Dilaporkan {{ $laporan->created_at->format('d M Y, H:i') }} WIB
                            </p>
                        </div>
                        <div class="flex flex-row sm:flex-col items-center sm:items-end gap-1.5 flex-shrink-0">
                            <x-status-badge :status="$laporan->status" />
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap
                                {{ $laporan->tingkat_keparahan === 'tinggi' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($laporan->tingkat_keparahan === 'sedang' ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200') }}">
                                Keparahan: {{ ucfirst($laporan->tingkat_keparahan) }}
                            </span>
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <h3 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Deskripsi Kejadian</h3>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $laporan->deskripsi }}</p>
                    </div>

                    <div id="lacak-map" class="h-[220px] rounded-xl border border-slate-200 z-0"></div>
                </div>
            </div>

            {{-- Card Tindak Lanjut & Bukti Penyelesaian --}}
            @if($laporan->tindak_lanjut || ($laporan->status === 'ditolak' && $laporan->verifikasi?->alasan_penolakan) || $laporan->foto_penyelesaian)
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-3">
                    <h3 class="text-base font-bold text-slate-900">Tindak Lanjut &amp; Penanganan</h3>
                    @if($laporan->tindak_lanjut || ($laporan->status === 'ditolak' && $laporan->verifikasi?->alasan_penolakan))
                        <div class="p-4 rounded-xl {{ $laporan->status === 'ditolak' ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-[#EBF3FF] border border-blue-200 text-slate-800' }} text-sm leading-relaxed">
                            {{ $laporan->tindak_lanjut ?? $laporan->verifikasi->alasan_penolakan }}
                            @if($laporan->isSelesai() && $laporan->tanggal_selesai)
                                <p class="text-xs text-emerald-700 font-semibold mt-2">
                                    Selesai ditangani pada: {{ $laporan->tanggal_selesai->format('d M Y, H:i') }} WIB
                                </p>
                            @endif
                        </div>
                    @endif
                    @if($laporan->foto_penyelesaian)
                        <div>
                            <p class="text-xs font-semibold text-slate-600 mb-2">Foto Bukti Penyelesaian</p>
                            <img src="{{ asset('storage/' . $laporan->foto_penyelesaian) }}" alt="Foto Bukti Penyelesaian"
                                 class="max-h-64 rounded-xl border border-slate-200 object-cover">
                        </div>
                    @endif
                </div>
            @endif

            {{-- Card Timeline Riwayat Status --}}
            <x-timeline-status :logs="$laporan->statusLogs" />
</div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 text-center">
                <p class="text-sm text-slate-600">Belum memiliki laporan? Sampaikan masalah lingkungan di sekitarmu tanpa perlu login.</p>
                <a href="{{ route('guest.laporan.create') }}"
                   class="inline-flex items-center gap-2 mt-3 px-5 py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                    Buat Laporan Cepat
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if(isset($laporan))
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/kabupaten-bandung-map.js') }}"></script>
<script>
const kabupatenMap = KabupatenBandungMap.create('lacak-map', { zoom: 10, skipTiles: true });
const map = kabupatenMap.map;
const reportPoint = [{{ $laporan->latitude }}, {{ $laporan->longitude }}];
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OSM' }).addTo(map);
kabupatenMap.ready.then(function() {
    if (kabupatenMap.isAllowed(reportPoint)) {
        map.setView(reportPoint, 15);
        L.circleMarker(reportPoint, {
            radius: 10, fillColor: '{{ $laporan->kategori?->warna ?? '#0052CC' }}', color: 'white', weight: 3, fillOpacity: 0.9
        }).addTo(map);
    } else if (kabupatenMap.boundaryLayer) {
        map.fitBounds(kabupatenMap.boundaryLayer.getBounds(), { padding: [16, 16] });
    }
});
</script>
@endif
@endpush
