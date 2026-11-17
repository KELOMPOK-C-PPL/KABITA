@extends('layouts.app')

@section('title', 'Beranda — Kabupaten Bandung Informasi Transformasi dan Aspirasi')

@section('content')
{{-- 1. Hero Banner (JAKI Style) --}}
<section class="pt-6 pb-10 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="bg-[#EEF5FF] rounded-[28px] px-6 py-10 sm:px-12 sm:py-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">

                {{-- Left: Friendly Welcoming Copy & Quick Search --}}
                <div class="lg:col-span-7">
                    <p class="text-sm font-medium text-[#0057D8] mb-2">
                        Kabupaten Bandung Informasi Transformasi dan Aspirasi
                    </p>
                    <h1 class="text-2xl sm:text-4xl font-bold text-slate-900 leading-snug mb-4">
                        Satu pintu layanan warga untuk pelaporan wilayah &amp; informasi transportasi.
                    </h1>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed mb-7">
                        Sampaikan laporan fasilitas umum di lingkunganmu, pantau tindak lanjut petugas dinas secara terbuka, dan cek informasi rute angkutan umum Kabupaten Bandung melalui <strong class="font-semibold text-slate-800">Dasbor Pelaporan Masalah Wilayah</strong> KABITA.
                    </p>

                    {{-- Quick Search Bar (Cari Rute Transportasi) --}}
                    <form method="GET" action="{{ route('transportasi.index') }}"
                          class="bg-white p-1.5 rounded-full shadow-sm border border-blue-100 flex items-center max-w-lg mb-6">
                        <div class="pl-4 pr-2 text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" name="q"
                               placeholder="Cari rute transportasi (contoh: Baleendah, Cicaheum, Alun-alun)..."
                               class="w-full py-2 px-2 text-sm text-slate-800 placeholder-slate-400 focus:outline-none bg-transparent">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-full bg-[#0057D8] hover:bg-[#0044AA] text-white text-sm font-semibold transition-colors flex-shrink-0">
                            Cari Rute
                        </button>
                    </form>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('peta.index') }}"
                           class="px-5 py-2.5 rounded-full bg-[#0057D8] hover:bg-[#0044AA] text-white font-semibold text-sm transition-colors">
                            Lihat Peta Laporan
                        </a>
                        @guest
                            <a href="{{ route('warga.laporan.cepat') }}"
                               class="px-5 py-2.5 rounded-full bg-white hover:bg-slate-50 text-slate-800 border border-slate-200 font-semibold text-sm transition-colors">
                                Lapor Masalah Warga
                            </a>
                        @else
                            <a href="{{ auth()->user()->isAdminOrDinas() ? route('admin.dashboard') : route('warga.laporan.create') }}"
                               class="px-5 py-2.5 rounded-full bg-white hover:bg-slate-50 text-slate-800 border border-slate-200 font-semibold text-sm transition-colors">
                                {{ auth()->user()->isAdminOrDinas() ? 'Buka Dashboard Admin' : 'Buat Laporan Baru' }}
                            </a>
                        @endguest
                    </div>
                </div>

                {{-- Right: Clean Summary Status Card --}}
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-3xl p-6 shadow-sm border border-blue-100/80">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm font-semibold text-slate-800">Ringkasan Layanan Hari Ini</span>
                            <span class="text-xs font-medium text-[#0057D8] bg-[#EBF3FF] px-3 py-1 rounded-full">
                                Data Terkini
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <div class="p-3.5 rounded-2xl bg-[#F5F8FC]">
                                <div class="text-2xl font-bold text-slate-900">{{ $stats['total_laporan'] }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Laporan Masuk</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-[#F5F8FC]">
                                <div class="text-2xl font-bold text-emerald-600">{{ $stats['selesai'] ?? 0 }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Selesai Ditangani</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-[#F5F8FC]">
                                <div class="text-2xl font-bold text-slate-900">{{ $stats['total_moda'] }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">Trayek Transportasi</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-[#F5F8FC]">
                                <div class="text-2xl font-bold text-[#0057D8]">{{ $stats['moda_normal'] }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Armada Normal
                                    @if($stats['moda_terkendala'] > 0)
                                        <span class="text-amber-600 font-medium">· {{ $stats['moda_terkendala'] }} terkendala</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100">
                            <p class="text-xs font-medium text-slate-400 mb-2">Laporan Terverifikasi Terbaru</p>
                            @forelse($liveLaporan->take(1) as $lv)
                                <a href="{{ route('peta.show', $lv->id) }}"
                                   class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-[#F5F8FC] hover:bg-[#EBF3FF]/60 transition-colors">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-800 truncate">
                                            {{ $lv->judul ?? $lv->kategori?->nama_kategori ?? 'Laporan #' . $lv->id }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 truncate">Kec. {{ $lv->wilayah }}</p>
                                    </div>
                                    <span class="text-[11px] font-semibold text-[#0057D8] flex-shrink-0">Lihat →</span>
                                </a>
                            @empty
                                <p class="text-xs text-slate-400 py-1">Belum ada laporan terverifikasi.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

{{-- 2. Kategori Layanan Utama (JAKI Super-App Service Tiles) --}}
<section class="py-8 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Layanan Utama KABITA</h2>
            <p class="text-sm text-slate-500 mt-1">Pilih layanan yang kamu butuhkan hari ini</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('warga.laporan.cepat') }}"
               class="group p-5 rounded-2xl bg-[#F5F8FC] hover:bg-[#EBF3FF] transition-colors flex flex-col justify-between">
                <div>
                    <div class="w-11 h-11 rounded-2xl bg-white text-[#0057D8] flex items-center justify-center mb-4 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900 group-hover:text-[#0057D8] transition-colors">Lapor Warga</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1">
                        Laporkan kerusakan jalan, banjir, sampah liar, atau lampu PJU mati dengan foto dan titik lokasi.
                    </p>
                </div>
                <span class="text-xs font-semibold text-[#0057D8] mt-4 inline-block">Buat laporan →</span>
            </a>

            <a href="{{ route('peta.index') }}"
               class="group p-5 rounded-2xl bg-[#F5F8FC] hover:bg-[#EBF3FF] transition-colors flex flex-col justify-between">
                <div>
                    <div class="w-11 h-11 rounded-2xl bg-white text-[#0057D8] flex items-center justify-center mb-4 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900 group-hover:text-[#0057D8] transition-colors">Peta Persebaran</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1">
                        Pantau titik lokasi laporan warga yang telah diverifikasi dan progres penanganannya di tiap kecamatan.
                    </p>
                </div>
                <span class="text-xs font-semibold text-[#0057D8] mt-4 inline-block">Buka peta →</span>
            </a>

            <a href="{{ route('transportasi.index') }}"
               class="group p-5 rounded-2xl bg-[#F5F8FC] hover:bg-[#EBF3FF] transition-colors flex flex-col justify-between">
                <div>
                    <div class="w-11 h-11 rounded-2xl bg-white text-[#0057D8] flex items-center justify-center mb-4 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8m-8 4h8m-6 4h4M5 3h14a2 2 0 012 2v11a3 3 0 01-3 3H6a3 3 0 01-3-3V5a2 2 0 012-2zm2 16v2m10-2v2"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900 group-hover:text-[#0057D8] transition-colors">Transportasi Publik</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1">
                        Cek rute koridor bus, angkot, dan feeder beserta titik pemberhentian halte, tarif, serta jam operasional.
                    </p>
                </div>
                <span class="text-xs font-semibold text-[#0057D8] mt-4 inline-block">Cek rute →</span>
            </a>

            <a href="{{ route('informasi-layanan.index') }}"
               class="group p-5 rounded-2xl bg-[#F5F8FC] hover:bg-[#EBF3FF] transition-colors flex flex-col justify-between">
                <div>
                    <div class="w-11 h-11 rounded-2xl bg-white text-[#0057D8] flex items-center justify-center mb-4 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900 group-hover:text-[#0057D8] transition-colors">Panduan Layanan</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1">
                        Pelajari tahapan verifikasi laporan warga, kategori masalah yang dilayani dinas, dan cara menggunakan KABITA.
                    </p>
                </div>
                <span class="text-xs font-semibold text-[#0057D8] mt-4 inline-block">Baca panduan →</span>
            </a>
        </div>
    </div>
</section>

{{-- 3. Perkembangan Laporan Warga Terbaru --}}
<section class="py-10 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Laporan Warga Terkini</h2>
                <p class="text-sm text-slate-500 mt-0.5">Laporan warga yang sudah diverifikasi dan sedang ditindaklanjuti oleh dinas terkait</p>
            </div>
            <a href="{{ route('peta.index') }}" class="text-sm font-semibold text-[#0057D8] hover:underline">
                Lihat semua di peta →
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-14">
            @forelse($laporanTerbaru as $lap)
                <a href="{{ route('peta.show', $lap->id) }}"
                   class="group bg-white rounded-2xl border border-slate-200/80 hover:border-[#0057D8]/50 transition-colors p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="text-xs font-medium text-slate-600 bg-[#F5F8FC] px-3 py-1 rounded-full">
                                {{ $lap->kategori?->nama_kategori ?? 'Tanpa Kategori' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $lap->status == 'diverifikasi' ? 'bg-blue-50 text-[#0057D8]' : '' }}
                                {{ $lap->status == 'diproses' ? 'bg-amber-50 text-amber-700' : '' }}
                                {{ $lap->status == 'selesai' ? 'bg-emerald-50 text-emerald-700' : '' }}">
                                {{ $lap->status_label }}
                            </span>
                        </div>
                        <h3 class="font-semibold text-slate-900 group-hover:text-[#0057D8] transition-colors text-base mb-1.5 line-clamp-1">
                            {{ $lap->judul ?? $lap->kategori?->nama_kategori ?? 'Laporan #' . $lap->id }}
                        </h3>
                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed mb-4">{{ $lap->deskripsi }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Kecamatan {{ $lap->wilayah }}</span>
                        <span class="text-[#0057D8] font-medium">Detail laporan →</span>
                    </div>
                </a>
            @empty
                <div class="col-span-3 text-center py-10 text-slate-400 text-sm bg-[#F5F8FC] rounded-2xl">
                    Belum ada laporan aktif.
                </div>
            @endforelse
        </div>

        {{-- 4. Informasi Rute Transportasi Umum --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Rute Transportasi Publik</h2>
                <p class="text-sm text-slate-500 mt-0.5">Informasi trayek, tarif, dan kondisi operasional angkutan umum</p>
            </div>
            <a href="{{ route('transportasi.index') }}" class="text-sm font-semibold text-[#0057D8] hover:underline">
                Lihat seluruh trayek →
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse($transportasiUtama as $tr)
                <a href="{{ route('transportasi.show', $tr->id) }}"
                   class="group bg-[#F5F8FC] hover:bg-[#EBF3FF]/70 rounded-2xl p-5 flex flex-col justify-between transition-colors">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-medium text-[#0057D8] bg-white px-2.5 py-0.5 rounded-full">{{ $tr->tipe }}</span>
                            <span class="text-xs font-medium {{ $tr->status_operasional === 'normal' ? 'text-emerald-700' : ($tr->status_operasional === 'tidak_beroperasi' ? 'text-rose-700' : 'text-amber-700') }}">
                                {{ ucfirst(str_replace('_', ' ', $tr->status_operasional)) }}
                            </span>
                        </div>
                        <h4 class="font-semibold text-slate-900 group-hover:text-[#0057D8] transition-colors text-sm mb-1">{{ $tr->nama_moda }}</h4>
                        <p class="text-xs text-slate-500 line-clamp-1 mb-3">{{ $tr->rute_asal }} ⇄ {{ $tr->rute_tujuan }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-200/60 flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-800">{{ $tr->tarif }}</span>
                        <span class="text-[#0057D8] font-medium">Lihat halte →</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full text-center py-10 text-slate-400 text-sm bg-[#F5F8FC] rounded-2xl">
                    Belum ada data transportasi aktif.
                </div>
            @endforelse
        </div>

    </div>
</section>
@endsection
