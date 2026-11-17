@extends('layouts.app')

@section('title', 'Dasbor Pelaporan Masalah Wilayah & Pemantauan Transportasi Umum')

@section('content')
{{-- 1. Hero Section KABITA --}}
<section class="relative bg-white border-b border-slate-200/80 py-12 lg:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">

            {{-- Left Column: Editorial Headline & Summary Metrics --}}
            <div class="lg:col-span-7">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-50 border border-teal-200/70 text-teal-800 text-xs font-semibold mb-5">
                    <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span>
                    <span>KABITA · Kabupaten Bandung Informasi Transformasi dan Aspirasi</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-[40px] font-extrabold text-slate-900 tracking-tight leading-[1.2] mb-4">
                    Dasbor Pelaporan Masalah Wilayah &amp; <span class="text-teal-700">Pemantauan Transportasi Umum</span>
                </h1>

                <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl mb-7">
                    Kanal layanan warga Kabupaten Bandung untuk menyampaikan laporan kondisi jalan, drainase, persampahan, dan fasilitas publik secara terverifikasi, sekaligus memantau rute serta jadwal operasional transportasi umum daerah.
                </p>

                <div class="flex flex-wrap items-center gap-3 mb-9">
                    <a href="{{ route('peta.index') }}"
                       class="px-5 py-2.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm transition-colors inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                        <span>Buka Peta Persebaran</span>
                    </a>
                    <a href="{{ route('transportasi.index') }}"
                       class="px-5 py-2.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:border-slate-400 font-semibold text-sm transition-colors inline-flex items-center gap-2">
                        <span>Cek Rute Transportasi</span>
                    </a>
                    @guest
                        <a href="{{ route('register') }}"
                           class="px-4 py-2.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 font-medium text-sm transition-colors">
                            Daftar Akun Warga →
                        </a>
                    @else
                        <a href="{{ auth()->user()->isAdminOrDinas() ? route('admin.dashboard') : route('warga.laporan.create') }}"
                           class="px-4 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm transition-colors">
                            {{ auth()->user()->isAdminOrDinas() ? 'Buka Panel Admin' : '+ Buat Laporan Baru' }}
                        </a>
                    @endguest
                </div>

                {{-- Ringkasan Angka Aktual (FR-5) --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-6 border-t border-slate-200/80">
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                        <div class="text-2xl font-bold text-slate-900">{{ $stats['total_laporan'] }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Total Laporan Masuk</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                        <div class="text-2xl font-bold text-emerald-700">{{ $stats['selesai'] ?? 0 }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Laporan Selesai</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                        <div class="text-2xl font-bold text-slate-900">{{ $stats['total_moda'] }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Rute Transportasi</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                        <div class="text-2xl font-bold text-teal-700">{{ $stats['moda_normal'] }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            Armada Normal
                            @if($stats['moda_terkendala'] > 0)
                                <span class="text-amber-700 font-medium">· {{ $stats['moda_terkendala'] }} terkendala</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Clean Editorial Live Status Panel --}}
            <div class="lg:col-span-5">
                <div class="bg-slate-50/70 rounded-2xl border border-slate-200/90 p-5 sm:p-6">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200/80">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Pantauan Layanan Terkini</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Data aktual laporan warga &amp; operasional armada</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            Aktif
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @if($liveTransport)
                            @php $trNormal = $liveTransport->status_operasional === 'normal'; @endphp
                            <a href="{{ route('transportasi.show', $liveTransport->id) }}"
                               class="block bg-white rounded-xl p-3.5 border border-slate-200/80 hover:border-teal-600/40 transition-colors">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block mb-0.5">
                                            Transportasi · {{ $liveTransport->tipe }}
                                        </span>
                                        <p class="text-xs font-bold text-slate-900 truncate">{{ $liveTransport->nama_moda }}</p>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $liveTransport->rute_asal }} ⇄ {{ $liveTransport->rute_tujuan }}</p>
                                    </div>
                                    <span class="flex-shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded border {{ $trNormal ? 'text-emerald-800 bg-emerald-50 border-emerald-200' : 'text-amber-800 bg-amber-50 border-amber-200' }}">
                                        {{ ucfirst(str_replace('_', ' ', $liveTransport->status_operasional)) }}
                                    </span>
                                </div>
                            </a>
                        @endif

                        @forelse($liveLaporan as $lv)
                            <a href="{{ route('peta.show', $lv->id) }}"
                               class="block bg-white rounded-xl p-3.5 border border-slate-200/80 hover:border-teal-600/40 transition-colors">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block mb-0.5">
                                            {{ $lv->kategori?->nama_kategori ?? 'Laporan Warga' }} · {{ $lv->wilayah }}
                                        </span>
                                        <p class="text-xs font-bold text-slate-900 line-clamp-1">
                                            {{ $lv->judul ?? $lv->kategori?->nama_kategori ?? 'Laporan #' . $lv->id }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ $lv->deskripsi }}</p>
                                    </div>
                                    <span class="flex-shrink-0 text-[10px] font-semibold px-2 py-0.5 rounded border
                                        {{ $lv->status === 'selesai' ? 'text-emerald-800 bg-emerald-50 border-emerald-200' : ($lv->status === 'diproses' ? 'text-blue-800 bg-blue-50 border-blue-200' : 'text-slate-700 bg-slate-100 border-slate-200') }}">
                                        {{ $lv->status === 'selesai' ? 'Selesai' : ($lv->status === 'diproses' ? 'Diproses' : 'Terverifikasi') }}
                                    </span>
                                </div>
                            </a>
                        @empty
                            <div class="bg-white rounded-xl p-4 border border-slate-200/80 text-center text-xs text-slate-500">
                                Belum ada laporan terverifikasi.
                            </div>
                        @endforelse
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-slate-200/80 flex items-center justify-between text-xs text-slate-500">
                        <span>Kabupaten Bandung</span>
                        <a href="{{ route('peta.index') }}" class="font-semibold text-teal-700 hover:underline">Lihat peta lengkap →</a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- 2. Dua Komponen Layanan Utama --}}
<section class="py-12 lg:py-14 bg-[#F8FAFC] border-b border-slate-200/70">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-8">
            <p class="text-xs font-bold uppercase tracking-wider text-teal-700 mb-1">Cakupan Layanan KABITA</p>
            <h2 class="text-2xl font-bold text-slate-900">Dua Layanan Terintegrasi dalam Satu Portal</h2>
            <p class="text-sm text-slate-600 mt-1">Memudahkan warga menyampaikan aspirasi perbaikan lingkungan sekaligus mengakses informasi angkutan umum.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Pilar 1 --}}
            <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/90 flex flex-col justify-between">
                <div>
                    <div class="inline-flex items-center gap-2 text-xs font-bold text-teal-800 bg-teal-50 border border-teal-200/60 px-2.5 py-1 rounded-md mb-4">
                        <span>01 · Aspirasi &amp; Kewilayahan</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Pelaporan Masalah Lingkungan &amp; Infrastruktur</h3>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        Sampaikan permasalahan jalan berlubang, banjir/genangan, lampu penerangan jalan padam, hingga penumpukan sampah liar lengkap dengan titik koordinat peta dan dokumentasi foto lapangan.
                    </p>
                    <ul class="space-y-2 text-xs text-slate-600 mb-6">
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span>
                            <span>Verifikasi faktual oleh administrator &amp; penerusan ke dinas terkait</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span>
                            <span>Pemantauan status penanganan secara transparan hingga tuntas</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-600"></span>
                            <span>Pemetaan titik kejadian berbasis kecamatan di Kabupaten Bandung</span>
                        </li>
                    </ul>
                </div>
                <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
                    <a href="{{ route('peta.index') }}" class="px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition-colors">
                        Jelajahi Peta Laporan
                    </a>
                    <a href="{{ route('informasi-layanan.index') }}" class="px-3.5 py-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 text-xs font-semibold transition-colors">
                        Alur Pelaporan →
                    </a>
                </div>
            </div>

            {{-- Pilar 2 --}}
            <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/90 flex flex-col justify-between">
                <div>
                    <div class="inline-flex items-center gap-2 text-xs font-bold text-blue-800 bg-blue-50 border border-blue-200/60 px-2.5 py-1 rounded-md mb-4">
                        <span>02 · Mobilitas Publik</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Informasi Rute &amp; Operasional Transportasi Umum</h3>
                    <p class="text-sm text-slate-600 leading-relaxed mb-5">
                        Temukan informasi koridor bus, angkutan kota, dan kereta pengumpan (*feeder*) beserta urutan halte pemberhentian, jam operasional, tarif resmi, serta status kelancaran rute.
                    </p>
                    <ul class="space-y-2 text-xs text-slate-600 mb-6">
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            <span>Pencarian trayek berdasarkan lokasi keberangkatan, tujuan, atau halte</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            <span>Informasi tarif resmi dan jadwal keberangkatan armada</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            <span>Pemberitahuan kondisi operasional (Normal, Terkendala, atau Pengalihan)</span>
                        </li>
                    </ul>
                </div>
                <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
                    <a href="{{ route('transportasi.index') }}" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors">
                        Lihat Daftar Trayek
                    </a>
                    <a href="{{ route('informasi-layanan.index') }}" class="px-3.5 py-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 text-xs font-semibold transition-colors">
                        Panduan Transportasi →
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3. Daftar Laporan Terbaru & Rute Transportasi --}}
<section class="py-12 lg:py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Laporan Terkini --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Laporan Warga Terverifikasi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Daftar laporan terbaru yang telah diverifikasi dan sedang maupun selesai ditangani instansi terkait.</p>
            </div>
            <a href="{{ route('peta.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">
                Lihat seluruh laporan di peta →
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-14">
            @forelse($laporanTerbaru as $lap)
                <div class="bg-white rounded-xl border border-slate-200/90 hover:border-slate-300 transition-colors p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700">
                                {{ $lap->kategori?->ikon }} {{ $lap->kategori?->nama_kategori ?? 'Tanpa Kategori' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold
                                {{ $lap->status == 'diverifikasi' ? 'bg-blue-50 text-blue-800 border border-blue-200/60' : '' }}
                                {{ $lap->status == 'diproses' ? 'bg-amber-50 text-amber-800 border border-amber-200/60' : '' }}
                                {{ $lap->status == 'selesai' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200/60' : '' }}">
                                {{ $lap->status_label }}
                            </span>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm mb-1.5 line-clamp-1">
                            {{ $lap->judul ?? $lap->kategori?->nama_kategori ?? 'Laporan #' . $lap->id }}
                        </h3>
                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed mb-4">{{ $lap->deskripsi }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Kec. {{ $lap->wilayah }}</span>
                        <a href="{{ route('peta.show', $lap->id) }}" class="text-teal-700 font-semibold hover:underline">Detail →</a>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-8 text-slate-400 text-sm border border-dashed border-slate-200 rounded-xl">
                    Belum ada laporan aktif.
                </div>
            @endforelse
        </div>

        {{-- Cuplikan Rute Transportasi --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Informasi Trayek Transportasi Umum</h2>
                <p class="text-xs text-slate-500 mt-0.5">Ringkasan rute dan status operasional angkutan umum aktif.</p>
            </div>
            <a href="{{ route('transportasi.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">
                Lihat semua moda &amp; jadwal →
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse($transportasiUtama as $tr)
                <div class="bg-slate-50/70 rounded-xl border border-slate-200/90 p-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 px-2 py-0.5 rounded">{{ $tr->tipe }}</span>
                            <span class="text-[11px] font-semibold {{ $tr->status_operasional === 'normal' ? 'text-emerald-700' : ($tr->status_operasional === 'tidak_beroperasi' ? 'text-rose-700' : 'text-amber-700') }}">
                                {{ ucfirst(str_replace('_', ' ', $tr->status_operasional)) }}
                            </span>
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm mb-1">{{ $tr->nama_moda }}</h4>
                        <p class="text-xs text-slate-500 line-clamp-1 mb-3">{{ $tr->rute_asal }} ⇄ {{ $tr->rute_tujuan }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-200/70 flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-800">{{ $tr->tarif }}</span>
                        <a href="{{ route('transportasi.show', $tr->id) }}" class="text-teal-700 hover:underline font-semibold">Detail Rute →</a>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-8 text-slate-400 text-sm border border-dashed border-slate-200 rounded-xl">
                    Belum ada data transportasi aktif.
                </div>
            @endforelse
        </div>

    </div>
</section>
@endsection
