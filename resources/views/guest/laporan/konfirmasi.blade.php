@extends('layouts.app')

@section('title', 'Konfirmasi Laporan')

@section('content')
<div class="bg-[#F8FAFC] min-h-screen py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8 text-center">
        {{-- Check Icon --}}
        <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-5">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Laporan Berhasil Dikirim</h1>
        <p class="text-sm text-slate-500 mt-2 leading-relaxed">
            Terima kasih telah berpartisipasi. Laporan Anda telah masuk ke sistem dan sedang menunggu verifikasi petugas.
        </p>

        {{-- Kode Tiket Box --}}
        <div class="mt-6 bg-[#F8FAFC] border border-slate-200 rounded-2xl p-4">
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Kode Tiket Laporan Anda</p>
            <div class="mt-2 flex items-center justify-center gap-3">
                <span id="kode-tiket-text" class="font-mono text-2xl font-bold text-[#0052CC] tracking-wider">
                    {{ $laporan->kode_tiket }}
                </span>
                <button type="button"
                        onclick="salinKode()"
                        id="btn-salin"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#EBF3FF] hover:bg-blue-100 text-[#0052CC] text-xs font-semibold transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span id="salin-label">Salin Kode</span>
                </button>
            </div>
            <p class="text-[11px] text-slate-400 mt-2">Simpan kode tiket ini sebagai bukti pelaporan Anda.</p>
        </div>

        {{-- Ringkasan Singkat --}}
        <div class="mt-6 text-left bg-slate-50/70 rounded-2xl border border-slate-100 p-4 space-y-2.5 text-sm">
            <div class="flex items-center justify-between gap-2">
                <span class="text-slate-500 text-xs">Judul</span>
                <span class="font-semibold text-slate-800 text-right truncate max-w-[230px]">{{ $laporan->judul }}</span>
            </div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-slate-500 text-xs">Kategori</span>
                <span class="font-medium text-slate-700">{{ $laporan->kategori?->nama_kategori ?? 'Umum' }}</span>
            </div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-slate-500 text-xs">Wilayah</span>
                <span class="font-medium text-slate-700">Kec. {{ $laporan->wilayah }}</span>
            </div>
            <div class="flex items-center justify-between gap-2">
                <div data-live-laporan class="contents">
                <span class="text-slate-500 text-xs">Status</span>
                <x-status-badge :status="$laporan->status" />
                </div>
            </div>
        </div>

        {{-- CTAs --}}
        <div class="mt-7 flex flex-col sm:flex-row gap-3">
            <a href="{{ route('guest.laporan.lacak.hasil', $laporan->kode_tiket) }}"
               class="flex-1 py-3 px-4 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                Lacak Status Laporan
            </a>
            <a href="{{ route('home') }}"
               class="flex-1 py-3 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function salinKode() {
    const kode = document.getElementById('kode-tiket-text').textContent.trim();
    const label = document.getElementById('salin-label');
    if (navigator.clipboard) {
        navigator.clipboard.writeText(kode).then(function() {
            label.textContent = 'Tersalin';
            setTimeout(function() { label.textContent = 'Salin Kode'; }, 2000);
        });
    }
}
</script>
@endpush
