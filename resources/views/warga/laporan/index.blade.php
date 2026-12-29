@extends('layouts.dashboard')

@section('title', 'Laporan Saya')
@section('page-title', 'Laporan Saya')

@section('content')
{{-- Baris Metrik Pribadi --}}
@if(isset($stats))
<div data-live-laporan class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-metric-card label="Total Laporan" :value="$stats['total']" accent="border-l-[#0052CC]" />
    <x-metric-card label="Menunggu Verifikasi" :value="$stats['pending']" accent="border-l-amber-500" />
    <x-metric-card label="Sedang Diproses" :value="$stats['proses']" accent="border-l-sky-500" />
    <x-metric-card label="Selesai" :value="$stats['selesai']" accent="border-l-emerald-500" />
</div>
@endif

{{-- Header & Action Buttons --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div>
        <h2 class="text-lg sm:text-xl font-bold text-slate-900">Riwayat Laporan Saya</h2>
        <p class="text-xs text-slate-500 mt-0.5">Daftar semua pengaduan yang pernah Anda kirimkan.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('warga.laporan.cepat') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 text-sm font-semibold transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
            <span>Lapor Cepat</span>
        </a>
        <a href="{{ route('warga.laporan.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Buat Laporan</span>
        </a>
    </div>
</div>

{{-- Filter Status Pills --}}
<div class="flex items-center gap-2 overflow-x-auto pb-2 mb-5">
    @php
        $statusTabs = [
            ''             => 'Semua',
            'pending'      => 'Menunggu',
            'diverifikasi' => 'Terverifikasi',
            'diproses'     => 'Diproses',
            'selesai'      => 'Selesai',
            'ditolak'      => 'Ditolak',
        ];
        $activeStatus = request('status', '');
    @endphp
    @foreach($statusTabs as $val => $label)
        <a href="{{ route('warga.laporan.index', $val !== '' ? ['status' => $val] : []) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition-colors border
                  {{ $activeStatus === $val
                      ? 'bg-[#0052CC] text-white border-[#0052CC]'
                      : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

{{-- Daftar Laporan --}}
<div data-live-laporan class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($laporans->isEmpty())
        <div class="text-center py-16 px-4">
            <div class="w-14 h-14 rounded-2xl bg-[#EBF3FF] text-[#0052CC] flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-800">Belum Ada Laporan</h3>
            <p class="text-sm text-slate-500 mt-1 mb-6">Anda belum memiliki laporan pada kategori status ini.</p>
            <a href="{{ route('warga.laporan.create') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                Buat Laporan Pertama
            </a>
        </div>
    @else
        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70">
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Tiket & Judul</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Wilayah</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Keparahan</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
                        <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Tanggal</th>
                        <th class="text-right px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($laporans as $laporan)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-4">
                            @if($laporan->kode_tiket)
                                <span class="font-mono text-[11px] font-semibold text-[#0052CC] block mb-0.5">{{ $laporan->kode_tiket }}</span>
                            @endif
                            <div class="font-bold text-slate-900 text-sm">{{ $laporan->judul ?? $laporan->kategori?->nama_kategori }}</div>
                            <span class="text-xs text-slate-500">{{ $laporan->kategori?->ikon }} {{ $laporan->kategori?->nama_kategori }}</span>
                        </td>
                        <td class="px-5 py-4 text-slate-600 text-sm">{{ $laporan->wilayah }}</td>
                        <td class="px-5 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border
                                {{ $laporan->tingkat_keparahan === 'tinggi' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($laporan->tingkat_keparahan === 'sedang' ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200') }}">
                                {{ ucfirst($laporan->tingkat_keparahan) }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <x-status-badge :status="$laporan->status" />
                            @if($laporan->isMenungguHapus())
                                <span class="block mt-1 text-[11px] text-amber-600 font-medium">Menunggu Verifikasi Hapus</span>
                            @elseif($laporan->status_penghapusan === 'ditolak_hapus')
                                <span class="block mt-1 text-[11px] text-rose-600 font-medium">Hapus Ditolak Admin</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-slate-500 text-xs">{{ $laporan->created_at->format('d M Y') }}</td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('warga.laporan.show', $laporan) }}" class="text-xs px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-medium hover:bg-slate-200 transition-colors">Detail</a>
                                @if($laporan->status === 'pending')
                                    <a href="{{ route('warga.laporan.edit', $laporan) }}" class="text-xs px-3 py-1.5 rounded-lg bg-[#EBF3FF] text-[#0052CC] font-medium hover:bg-blue-100 transition-colors">Edit</a>
                                @endif
                                @if($laporan->isMenungguHapus())
                                    <form method="POST" action="{{ route('warga.laporan.batal-hapus', $laporan) }}">
                                        @csrf
                                        <button type="submit" class="text-xs px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 font-medium hover:bg-amber-100 transition-colors">Batalkan</button>
                                    </form>
                                @elseif($laporan->status_penghapusan !== 'menunggu_verifikasi')
                                    <button type="button"
                                            onclick="openDeleteModal({{ $laporan->id }}, '{{ addslashes($laporan->kategori?->nama_kategori ?? 'Laporan') }} - {{ addslashes($laporan->wilayah) }}')"
                                            class="text-xs px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 font-medium hover:bg-rose-100 transition-colors">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="block md:hidden divide-y divide-slate-100">
            @foreach($laporans as $laporan)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        @if($laporan->kode_tiket)
                            <span class="font-mono text-[11px] font-semibold text-[#0052CC]">{{ $laporan->kode_tiket }}</span>
                        @endif
                        <h3 class="font-bold text-slate-900 text-sm mt-0.5">{{ $laporan->judul ?? $laporan->kategori?->nama_kategori }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $laporan->kategori?->nama_kategori }} · {{ $laporan->wilayah }}</p>
                    </div>
                    <x-status-badge :status="$laporan->status" />
                </div>
                <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
                    <span>{{ $laporan->created_at->format('d M Y') }}</span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('warga.laporan.show', $laporan) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">Detail</a>
                        @if($laporan->status === 'pending')
                            <a href="{{ route('warga.laporan.edit', $laporan) }}" class="px-3 py-1.5 rounded-lg bg-[#EBF3FF] text-[#0052CC] font-semibold">Edit</a>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="px-5 py-4 border-t border-slate-100">
            {{ $laporans->links() }}
        </div>
    @endif
</div>

{{-- Modal Permohonan Hapus --}}
<div id="modal-hapus" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md border border-slate-100">
        <div class="p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-slate-800">Ajukan Penghapusan Laporan</h3>
                    <p id="modal-laporan-info" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 mb-4 text-xs text-amber-800">
                Permohonan hapus akan dikirim ke admin untuk diverifikasi terlebih dahulu.
            </div>

            <form id="form-hapus" method="POST" action="">
                @csrf
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Alasan Penghapusan <span class="text-rose-500">*</span></label>
                <textarea name="alasan_penghapusan" rows="3" required minlength="10" maxlength="500"
                          placeholder="Jelaskan mengapa laporan ini perlu dihapus (min. 10 karakter)..."
                          class="w-full px-4 py-3 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-sm focus:outline-none resize-none"></textarea>
                <div class="flex gap-3 mt-4">
                    <button type="button" onclick="closeDeleteModal()"
                            class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-semibold hover:bg-slate-50 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 py-2.5 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition-colors">
                        Kirim Permohonan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function openDeleteModal(laporanId, laporanInfo) {
    document.getElementById('modal-laporan-info').textContent = laporanInfo;
    document.getElementById('form-hapus').action = `/warga/laporan/${laporanId}/ajukan-hapus`;
    document.getElementById('modal-hapus').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeDeleteModal() {
    document.getElementById('modal-hapus').classList.add('hidden');
    document.body.style.overflow = '';
}
document.getElementById('modal-hapus').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});
</script>
@endpush
@endsection
