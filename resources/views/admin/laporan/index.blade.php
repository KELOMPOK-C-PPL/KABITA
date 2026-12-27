@extends('layouts.dashboard')

@section('title', 'Kelola Seluruh Laporan')
@section('page-title', 'Kelola Seluruh Laporan Masuk')

@section('content')
{{-- Baris Metrik --}}
@if(isset($metrik))
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
    <x-metric-card label="Total Laporan" :value="$metrik['total']" accent="border-l-[#0052CC]" />
    <x-metric-card label="Menunggu" :value="$metrik['pending']" accent="border-l-amber-500" />
    <x-metric-card label="Terverifikasi" :value="$metrik['diverifikasi']" accent="border-l-blue-500" />
    <x-metric-card label="Diproses" :value="$metrik['diproses']" accent="border-l-sky-500" />
    <x-metric-card label="Selesai" :value="$metrik['selesai']" accent="border-l-emerald-500" />
</div>
@endif

{{-- Header & Export Button --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <div>
        <h2 class="text-lg sm:text-xl font-bold text-slate-900">Daftar Laporan Masuk</h2>
        <p class="text-xs text-slate-500 mt-0.5">Pantau dan kelola seluruh laporan masuk dari warga terdaftar maupun tamu.</p>
    </div>
    <div>
        <a href="{{ route('admin.laporan.export', request()->query()) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>Ekspor CSV / Excel</span>
        </a>
    </div>
</div>

{{-- Panel Filter Multi-Kriteria --}}
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 mb-6">
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Cari Kata Kunci / Tiket</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Kode tiket, judul, deskripsi, wilayah, pelapor..."
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-xs text-slate-800 focus:outline-none">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Status Penanganan</label>
            <select name="status" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-xs text-slate-800 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="diverifikasi" {{ request('status') == 'diverifikasi' ? 'selected' : '' }}>Terverifikasi</option>
                <option value="diproses" {{ request('status') == 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kategori</label>
            <select name="kategori_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-xs text-slate-800 focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $k)
                    <option value="{{ $k->id }}" {{ request('kategori_id') == $k->id ? 'selected' : '' }}>{{ $k->ikon }} {{ $k->nama_kategori }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Wilayah</label>
            <select name="wilayah" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-xs text-slate-800 focus:outline-none">
                <option value="">Semua Wilayah</option>
                @foreach($wilayahs as $w)
                    <option value="{{ $w->nama }}" {{ request('wilayah') == $w->nama ? 'selected' : '' }}>{{ $w->nama }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tipe Pelapor</label>
            <select name="tipe_pelapor" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0052CC] focus:ring-2 focus:ring-[#0052CC]/25 text-xs text-slate-800 focus:outline-none">
                <option value="">Semua Pelapor</option>
                <option value="warga" {{ request('tipe_pelapor') == 'warga' ? 'selected' : '' }}>Warga Terdaftar</option>
                <option value="tamu" {{ request('tipe_pelapor') == 'tamu' ? 'selected' : '' }}>Tamu / Guest</option>
            </select>
        </div>

        <div class="sm:col-span-2 lg:col-span-5 flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
            @if(request()->hasAny(['q', 'status', 'kategori_id', 'wilayah', 'tipe_pelapor']))
                <a href="{{ route('admin.laporan.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-700">Reset Filter</a>
            @endif
            <button type="submit" class="px-5 py-2.5 bg-[#0052CC] hover:bg-[#003E99] text-white text-xs font-semibold rounded-xl transition-colors">
                Terapkan Filter
            </button>
        </div>
    </form>
</div>

<p class="mb-3 px-1 text-xs text-slate-500">
    {{ $laporans->total() }} laporan ditemukan{{ request('q') ? ' untuk "' . request('q') . '"' : '' }}
</p>

{{-- Tabel & Card List Laporan --}}
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    {{-- Desktop Table --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-50/70 border-b border-slate-100 text-slate-500 font-semibold uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">Tiket & Waktu</th>
                    <th class="px-5 py-3.5">Judul & Kategori</th>
                    <th class="px-5 py-3.5">Pelapor</th>
                    <th class="px-5 py-3.5">Wilayah</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($laporans as $item)
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-4">
                            <span class="font-mono font-semibold text-[#0052CC] block">
                                {{ $item->kode_tiket ?? '#' . $item->id }}
                            </span>
                            <span class="text-[11px] text-slate-400">{{ $item->created_at->format('d/m/Y H:i') }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="font-bold text-slate-900 text-sm mb-1">{{ $item->judul ?? 'Laporan #' . $item->id }}</div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium">
                                    {{ $item->kategori->ikon ?? '' }} {{ $item->kategori->nama_kategori ?? 'Umum' }}
                                </span>
                                @if($item->kategori && $item->kategori->dinas_terkait)
                                    <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full bg-[#EBF3FF] text-[#0052CC] font-semibold">
                                        {{ $item->kategori->dinas_terkait }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-1.5">
                                <span class="font-semibold text-slate-900">{{ $item->nama_pelapor_display }}</span>
                                @if($item->isGuestReport())
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Tamu</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#0052CC] border border-blue-200">Warga</span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-400 block mt-0.5">
                                {{ $item->isGuestReport() ? ($item->kontak_pelapor ?? '-') : ($item->user->email ?? '-') }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="font-medium text-slate-800">{{ $item->wilayah }}</span>
                        </td>
                        <td class="px-5 py-4">
                            <x-status-badge :status="$item->status" />
                        </td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('admin.laporan.show', $item->id) }}"
                               class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-[#EBF3FF] hover:bg-[#0052CC] text-[#0052CC] hover:text-white text-xs font-semibold transition-colors">
                                Kelola / Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400 text-sm">
                            Belum ada laporan yang sesuai dengan kriteria filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Card List --}}
    <div class="block md:hidden divide-y divide-slate-100">
        @forelse($laporans as $item)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="font-mono text-[11px] font-semibold text-[#0052CC]">{{ $item->kode_tiket ?? '#' . $item->id }}</span>
                        <h3 class="font-bold text-slate-900 text-sm mt-0.5">{{ $item->judul ?? 'Laporan #' . $item->id }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $item->kategori->nama_kategori ?? 'Umum' }} · Kec. {{ $item->wilayah }}</p>
                    </div>
                    <x-status-badge :status="$item->status" />
                </div>
                <div class="flex items-center justify-between text-xs pt-1">
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-700 font-medium">{{ $item->nama_pelapor_display }}</span>
                        @if($item->isGuestReport())
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Tamu</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-[#0052CC] border border-blue-200">Warga</span>
                        @endif
                    </div>
                    <a href="{{ route('admin.laporan.show', $item->id) }}"
                       class="px-3.5 py-2 rounded-xl bg-[#0052CC] text-white font-semibold">
                        Kelola
                    </a>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-slate-400 text-sm">
                Belum ada laporan yang sesuai dengan kriteria filter.
            </div>
        @endforelse
    </div>

    <div class="p-4 border-t border-slate-100">
        {{ $laporans->links() }}
    </div>
</div>
@endsection
