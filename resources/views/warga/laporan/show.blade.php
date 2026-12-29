@extends('layouts.dashboard')

@section('title', 'Detail Laporan')
@section('page-title', 'Detail Laporan')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>#mini-map { height: 220px; border-radius: 12px; }</style>
@endpush

@section('content')
<div data-live-laporan class="contents">
<div class="max-w-3xl space-y-6">
    {{-- Laporan Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        @if($laporan->foto)
            <div class="bg-slate-900 border-b border-slate-100 flex items-center justify-center max-h-96 overflow-hidden">
                <img src="{{ asset('storage/' . $laporan->foto) }}" alt="Foto Laporan" class="w-full max-h-96 object-contain"
                     onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'p-8 text-center text-slate-400 text-sm\'>Foto laporan tidak dapat dimuat atau berkas tidak ditemukan di server.</div>';">
            </div>
        @endif
        <div class="p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        @if($laporan->kode_tiket)
                            <span class="font-mono text-xs px-2.5 py-0.5 rounded-full bg-[#EBF3FF] text-[#0052CC] font-semibold">
                                {{ $laporan->kode_tiket }}
                            </span>
                        @endif
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                            {{ $laporan->kategori?->ikon }} {{ $laporan->kategori?->nama_kategori ?? 'Umum' }}
                        </span>
                        @if($laporan->kategori?->dinas_terkait)
                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-blue-50 text-[#0052CC] font-semibold border border-blue-100">
                                {{ $laporan->kategori->dinas_terkait }}
                            </span>
                        @endif
                    </div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $laporan->judul ?? ($laporan->kategori?->nama_kategori ?? 'Laporan #' . $laporan->id) }}</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Kec. {{ $laporan->wilayah }}
                        @if($laporan->alamat_detail) · {{ $laporan->alamat_detail }} @endif
                        · Dilaporkan pada {{ $laporan->created_at->format('d M Y, H:i') }} WIB
                    </p>
                </div>
                <div class="flex flex-col items-end gap-1.5">
                    <x-status-badge :status="$laporan->status" />
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border
                        {{ $laporan->tingkat_keparahan === 'tinggi' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($laporan->tingkat_keparahan === 'sedang' ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200') }}">
                        Keparahan: {{ ucfirst($laporan->tingkat_keparahan) }}
                    </span>
                </div>
            </div>

            <p class="text-slate-700 text-sm leading-relaxed mb-6">{{ $laporan->deskripsi }}</p>

            @if($laporan->tindak_lanjut || $laporan->foto_penyelesaian)
                <div class="bg-[#EBF3FF] border border-blue-200 rounded-xl p-4 mb-4 space-y-3">
                    <div>
                        <p class="text-xs font-bold text-[#0052CC] uppercase tracking-wider mb-1">Tindak Lanjut Petugas</p>
                        @if($laporan->tindak_lanjut)
                            <p class="text-sm text-slate-800 leading-relaxed">{{ $laporan->tindak_lanjut }}</p>
                        @endif
                        @if($laporan->isSelesai() && $laporan->tanggal_selesai)
                            <p class="text-xs text-emerald-700 font-semibold mt-2">Ditandai selesai pada: {{ $laporan->tanggal_selesai->format('d M Y, H:i') }} WIB</p>
                        @endif
                    </div>
                    @if($laporan->foto_penyelesaian)
                        <div class="pt-2 border-t border-blue-200/70">
                            <p class="text-xs font-semibold text-[#0052CC] mb-2">Foto Bukti Penyelesaian</p>
                            <img src="{{ asset('storage/' . $laporan->foto_penyelesaian) }}" alt="Foto Bukti Penyelesaian"
                                 class="max-h-64 rounded-xl border border-blue-200 object-cover">
                        </div>
                    @endif
                </div>
            @endif

            @if($laporan->status === 'ditolak' && $laporan->verifikasi?->alasan_penolakan)
                <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 mb-4">
                    <p class="text-xs font-bold text-rose-700 uppercase tracking-wider mb-1">Alasan Penolakan</p>
                    <p class="text-sm text-rose-700">{{ $laporan->verifikasi->alasan_penolakan }}</p>
                </div>
            @endif

            <div id="mini-map" class="border border-slate-200 mb-4"></div>

            @if($laporan->status === 'pending')
                <div class="flex gap-3">
                    <a href="{{ route('warga.laporan.edit', $laporan) }}" class="flex-1 py-2.5 rounded-xl border border-[#0052CC] text-[#0052CC] text-sm font-semibold text-center hover:bg-[#EBF3FF] transition-colors">Edit</a>
                    <form method="POST" action="{{ route('warga.laporan.destroy', $laporan) }}" class="flex-1" onsubmit="return confirm('Hapus laporan ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-full py-2.5 rounded-xl border border-rose-300 text-rose-600 text-sm font-semibold hover:bg-rose-50 transition-colors">Hapus</button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    {{-- Notifikasi Permohonan Hapus --}}
    @if($laporan->isMenungguHapus())
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-start gap-3">
            <div>
                <p class="text-sm font-semibold text-amber-800">Permohonan Penghapusan Menunggu Verifikasi Admin</p>
                <p class="text-xs text-amber-700 mt-0.5">Diajukan pada {{ $laporan->tanggal_pengajuan_hapus->format('d M Y, H:i') }} WIB.</p>
                <p class="text-xs text-amber-600 mt-0.5">Alasan: "{{ $laporan->alasan_penghapusan }}"</p>
                <form method="POST" action="{{ route('warga.laporan.batal-hapus', $laporan) }}" class="mt-2">
                    @csrf
                    <button type="submit" class="text-xs px-3 py-1 rounded-lg border border-amber-400 text-amber-700 hover:bg-amber-100 transition-colors">
                        Batalkan Permohonan
                    </button>
                </form>
            </div>
        </div>
    @endif
    @if($laporan->status_penghapusan === 'ditolak_hapus')
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 flex items-start gap-3">
            <div class="flex-1">
                <p class="text-sm font-semibold text-rose-700">Permohonan Penghapusan Ditolak Admin</p>
                <p class="text-xs text-rose-600 mt-0.5">Laporan ini tidak jadi dihapus. Anda dapat mengajukan permohonan baru jika diperlukan.</p>
                @if($laporan->alasan_penolakan_hapus)
                    <div class="mt-2.5 p-2.5 bg-white/70 rounded-xl border border-rose-200/80">
                        <p class="text-xs font-semibold text-rose-800">Alasan Penolakan dari Admin:</p>
                        <p class="text-xs text-rose-700 mt-0.5 font-medium">"{{ $laporan->alasan_penolakan_hapus }}"</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Timeline Riwayat Perubahan Status (SCRUM-46) --}}
    <x-timeline-status :logs="$laporan->statusLogs" />

    {{-- Comments --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-800">Komentar ({{ $laporan->komentars->count() }})</h3>
            @if($laporan->status === 'diverifikasi')
                <a href="{{ route('peta.show', $laporan) }}"
                   class="text-xs px-3 py-1.5 rounded-lg bg-[#EBF3FF] text-[#0052CC] font-semibold hover:bg-blue-100 transition-colors">
                    Lihat di Peta & Beri Komentar
                </a>
            @endif
        </div>
        <div class="space-y-4">
            @forelse($laporan->komentars as $komentar)
                <div class="flex gap-3">
                    <div class="w-8 h-8 rounded-full bg-[#0052CC] text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                        {{ strtoupper(substr($komentar->user?->name ?? 'W', 0, 1)) }}
                    </div>
                    <div class="flex-1 bg-slate-50 rounded-xl p-3">
                        <p class="text-sm font-semibold text-slate-800">{{ $komentar->user?->name ?? 'Pengguna' }}</p>
                        <p class="text-sm text-slate-600 mt-1">{{ $komentar->isi }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ $komentar->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            @empty
                <div class="text-center py-6">
                    <p class="text-sm text-slate-400">Belum ada komentar.</p>
                    @if($laporan->status === 'diverifikasi')
                        <a href="{{ route('peta.show', $laporan) }}" class="inline-block mt-2 text-xs text-[#0052CC] hover:underline">
                            Tambah komentar via halaman peta →
                        </a>
                    @endif
                </div>
            @endforelse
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
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'© OSM'}).addTo(map);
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
@endpush
