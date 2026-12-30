@extends('layouts.app')

@section('title', 'Detail Laporan — Peta')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<div data-live-laporan class="contents">
<div class="bg-[#F8FAFC] min-h-screen py-8 sm:py-10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ route('peta.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-[#0052CC] mb-6 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Peta Persebaran</span>
        </a>

        <div class="bg-white rounded-3xl shadow-sm overflow-hidden border border-slate-100">
            @if($laporan->foto)
                <div class="bg-slate-900 border-b border-slate-100 flex items-center justify-center max-h-[460px] overflow-hidden">
                    <img src="{{ asset('storage/' . $laporan->foto) }}" alt="Foto laporan" class="w-full max-h-[460px] object-contain"
                         onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'p-8 text-center text-slate-400 text-sm\'>Foto laporan tidak dapat dimuat atau berkas tidak ditemukan di server.</div>';">
                </div>
            @endif

            <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-2.5">
                            @if($laporan->kode_tiket && auth()->check() && (auth()->id() === $laporan->user_id || auth()->user()->isAdminOrDinas()))
                                <span class="text-xs font-mono font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $laporan->kode_tiket }}
                                </span>
                            @endif
                            <span class="text-xs px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">
                                {{ $laporan->kategori?->ikon }} {{ $laporan->kategori?->nama_kategori ?? 'Umum' }}
                            </span>
                            @if($laporan->kategori?->dinas_terkait)
                                <span class="text-xs px-3 py-1 rounded-full bg-[#EBF3FF] text-[#0052CC] font-semibold border border-blue-200">
                                    {{ $laporan->kategori->dinas_terkait }}
                                </span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                            {{ $laporan->judul ?? $laporan->kategori?->nama_kategori ?? 'Laporan #' . $laporan->id }}
                        </h1>
                        <p class="text-slate-500 text-sm mt-1.5">
                            Wilayah: <strong class="text-slate-700">{{ $laporan->wilayah }}</strong>
                            @if($laporan->alamat_detail)
                                <span>({{ $laporan->alamat_detail }})</span>
                            @endif
                            &middot; Dilaporkan pada {{ $laporan->created_at?->format('d M Y, H:i') }} WIB
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <x-status-badge :status="$laporan->status" />
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border
                            {{ $laporan->tingkat_keparahan === 'tinggi' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($laporan->tingkat_keparahan === 'sedang' ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200') }}">
                            Keparahan: {{ ucfirst($laporan->tingkat_keparahan ?? 'sedang') }}
                        </span>
                    </div>
                </div>

                <p class="text-sm sm:text-base text-slate-700 leading-relaxed mb-6 whitespace-pre-line break-words">{{ $laporan->deskripsi }}</p>

                @if($laporan->tindak_lanjut)
                    <div class="bg-[#EBF3FF]/70 border border-blue-200 rounded-2xl p-5 mb-8">
                        <div class="flex items-center gap-2 text-[#0052CC] font-bold text-sm mb-1.5">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Catatan &amp; Tindak Lanjut Penanganan Dinas</span>
                        </div>
                        <p class="text-slate-800 text-sm leading-relaxed">{{ $laporan->tindak_lanjut }}</p>
                        @if($laporan->isSelesai() && $laporan->tanggal_selesai)
                            <div class="mt-2.5 text-xs text-emerald-700 font-semibold flex items-center gap-1.5">
                                <span>Selesai ditangani pada: {{ $laporan->tanggal_selesai->format('d M Y, H:i') }} WIB</span>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Mini Map --}}
                <div id="mini-map" class="w-full h-56 sm:h-64 rounded-2xl overflow-hidden mb-8 border border-slate-200"></div>

                {{-- Reporter Info --}}
                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 sm:p-5 mb-8 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs text-slate-500">Dilaporkan oleh</p>
                        <div class="flex items-center gap-2 mt-0.5">
                            <p class="font-bold text-slate-900 text-sm">{{ $laporan->nama_pelapor_display }}</p>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $laporan->isGuestReport() ? 'bg-slate-200 text-slate-700' : 'bg-[#EBF3FF] text-[#0052CC]' }}">
                                {{ $laporan->isGuestReport() ? 'Tamu' : 'Warga Terdaftar' }}
                            </span>
                        </div>
                    </div>
                    @if($laporan->verifikasi)
                        <div class="text-right">
                            <p class="text-xs text-emerald-700 font-semibold">Diverifikasi oleh Petugas</p>
                            <p class="text-xs text-slate-400">{{ $laporan->verifikasi->tanggal_verifikasi?->format('d M Y') }}</p>
                        </div>
                    @endif
                </div>

                {{-- Comments --}}
                <h2 class="text-lg font-bold text-slate-900 mb-4">Komentar Warga ({{ $laporan->komentars->count() }})</h2>

                {{-- Alert success/error --}}
                @if(session('success'))
                    <div class="mb-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                        {{ session('success') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="mb-4 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="space-y-4 mb-6">
                    @forelse($laporan->komentars as $komentar)
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-[#0052CC] flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                {{ mb_strtoupper(mb_substr($komentar->user?->name ?? 'W', 0, 1)) }}
                            </div>
                            <div class="flex-1 bg-slate-50 border border-slate-100 rounded-xl p-3.5">
                                <p class="text-sm font-semibold text-slate-900">{{ $komentar->user?->name ?? 'Warga' }}</p>
                                <p class="text-sm text-slate-600 mt-1 whitespace-pre-line break-words">{{ $komentar->isi }}</p>
                                <p class="text-xs text-slate-400 mt-1">{{ $komentar->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada komentar. Jadilah yang pertama memberikan informasi tambahan!</p>
                    @endforelse
                </div>
</div>

                {{-- Form Komentar / Login Gate --}}
                @auth
                    <form method="POST" action="{{ route('peta.komentar.store', $laporan) }}" class="flex gap-3">
                        @csrf
                        <div class="w-9 h-9 rounded-full bg-[#0052CC] flex items-center justify-center text-white text-xs font-bold flex-shrink-0 mt-0.5">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="flex-1 flex gap-2">
                            <input type="text" name="isi" placeholder="Tulis komentar Anda..." required minlength="3" maxlength="1000" value="{{ old('isi') }}"
                                   class="flex-1 px-4 py-2.5 rounded-xl bg-slate-100 border border-transparent text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0052CC]/25 focus:border-[#0052CC] transition-all">
                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors whitespace-nowrap">
                                Kirim
                            </button>
                        </div>
                    </form>
                @else
                    <div class="rounded-2xl border border-blue-200 bg-[#EBF3FF]/60 p-5 text-center">
                        <p class="text-sm font-semibold text-slate-800 mb-1">Ingin menambahkan informasi lapangan?</p>
                        <p class="text-xs text-slate-600 mb-4">Masuk ke akun warga Kabita untuk memberikan komentar atau pembaruan kondisi di lokasi.</p>
                        <div class="flex items-center justify-center gap-3">
                            <a href="{{ route('register') }}"
                               class="px-5 py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                                Daftar Akun
                            </a>
                            <a href="{{ route('login') }}"
                               class="px-5 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50 transition-colors">
                                Masuk
                            </a>
                        </div>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/kabupaten-bandung-map.js') }}"></script>
<script>
const kabupatenMap = KabupatenBandungMap.create('mini-map', { zoom: 10, skipTiles: true });
const map = kabupatenMap.map;
const reportPoint = [{{ $laporan->latitude }}, {{ $laporan->longitude }}];
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OSM' }).addTo(map);
kabupatenMap.ready.then(function() {
    if (kabupatenMap.isAllowed(reportPoint)) {
        map.setView(reportPoint, 16);
        const label = document.createElement('span');
        label.textContent = @json($laporan->kategori?->nama_kategori ?? 'Lokasi Laporan');
        L.circleMarker(reportPoint, {
            radius: 12, fillColor: @json($laporan->kategori?->warna ?? '#0052CC'), color: 'white', weight: 3, fillOpacity: 0.9
        }).addTo(map).bindPopup(label).openPopup();
    } else if (kabupatenMap.boundaryLayer) {
        map.fitBounds(kabupatenMap.boundaryLayer.getBounds(), { padding: [16, 16] });
    }
});
</script>
@endpush
