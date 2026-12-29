@extends('layouts.dashboard')

@section('title', 'Antrian Verifikasi')
@section('page-title', 'Antrian Verifikasi')

@section('content')
<div data-live-laporan class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900">Laporan Menunggu Verifikasi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Tinjau laporan masuk dari warga terdaftar maupun tamu sebelum dipublikasikan.</p>
        </div>
        <span class="px-3 py-1 rounded-full bg-[#EBF3FF] text-[#0052CC] text-xs font-semibold">
            {{ $laporans->total() }} menunggu
        </span>
    </div>

    @if($laporans->isEmpty())
        <div class="text-center py-16 px-4">
            <p class="font-semibold text-slate-700">Antrian Kosong</p>
            <p class="text-sm text-slate-400 mt-1">Semua laporan masuk sudah diproses.</p>
        </div>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($laporans as $laporan)
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 px-5 sm:px-6 py-4 hover:bg-slate-50/70 transition-colors">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center text-xl flex-shrink-0" style="background: {{ $laporan->kategori?->warna ?? '#0052CC' }}15">
                        {{ $laporan->kategori?->ikon ?? '•' }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-0.5">
                            @if($laporan->kode_tiket)
                                <span class="font-mono text-[11px] font-semibold text-[#0052CC]">{{ $laporan->kode_tiket }}</span>
                            @endif
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $laporan->judul ?? $laporan->kategori?->nama_kategori }}</p>
                            @if($laporan->isGuestReport())
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Tamu</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#0052CC] border border-blue-200">Warga</span>
                            @endif
                            @if($laporan->kategori?->dinas_terkait)
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium">
                                    {{ $laporan->kategori->dinas_terkait }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">{{ $laporan->nama_pelapor_display }} · Kec. {{ $laporan->wilayah }} · {{ $laporan->created_at->format('d M Y, H:i') }} WIB</p>
                        <p class="text-xs text-slate-400 mt-0.5 line-clamp-1">{{ $laporan->deskripsi }}</p>
                    </div>
                    <div class="flex items-center justify-between sm:justify-end gap-3">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold border
                            {{ $laporan->tingkat_keparahan === 'tinggi' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($laporan->tingkat_keparahan === 'sedang' ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200') }}">
                            {{ ucfirst($laporan->tingkat_keparahan) }}
                        </span>
                        <a href="{{ route('admin.laporan.show', $laporan) }}"
                           class="px-4 py-2 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-xs font-semibold transition-colors whitespace-nowrap">
                            Review
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="px-6 py-4 border-t border-slate-100">
            {{ $laporans->links() }}
        </div>
    @endif
</div>
@endsection
