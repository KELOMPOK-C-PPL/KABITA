@extends('layouts.app')

@section('title', 'Beranda — Kabupaten Bandung Informasi Transformasi dan Aspirasi')

@section('content')
{{-- 1. Hero Banner (Rich JAKI Civic Blue + Layered Visual Card) --}}
<section data-live-laporan class="pt-6 pb-4 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="relative overflow-hidden bg-white border border-[#0052CC] rounded-[28px] px-6 pt-10 pb-12 sm:px-12 sm:pt-12 sm:pb-14 text-[#0052CC] shadow-lg shadow-blue-900/5">
            {{-- Subtle Architectural SVG Pattern (Not AI blobs) --}}
            <svg class="absolute right-0 top-0 h-full w-1/2 text-[#0052CC]/[0.05] pointer-events-none hidden lg:block" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="320" cy="80" r="180" stroke="currentColor" stroke-width="2"/>
                <circle cx="320" cy="80" r="130" stroke="currentColor" stroke-width="2"/>
                <circle cx="320" cy="80" r="80" stroke="currentColor" stroke-width="2"/>
                <path d="M0 340 Q 180 260 400 320" stroke="currentColor" stroke-width="2" fill="none"/>
                <path d="M0 380 Q 200 300 400 360" stroke="currentColor" stroke-width="2" fill="none"/>
            </svg>

            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">

                {{-- Left: Welcoming Civic Copy + Search Bar --}}
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#EBF3FF] text-xs font-medium text-[#0052CC] mb-4 border border-blue-200">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        <span>Kabita · Kabupaten Bandung Informasi Transformasi dan Aspirasi</span>
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-bold text-[#0052CC] leading-snug mb-4">
                        Satu pintu layanan warga untuk pelaporan wilayah &amp; transportasi publik.
                    </h1>

                    <p class="text-sm sm:text-base text-[#0052CC]/85 leading-relaxed mb-7 max-w-xl">
                        Sampaikan pengaduan fasilitas lingkungan di sekitarmu, pantau tindak lanjut dinas terkait secara terbuka, dan cek rute angkutan umum melalui <strong class="font-semibold text-[#0052CC]">Dasbor Pelaporan Masalah Wilayah</strong> Kabita.
                    </p>

                    {{-- Quick Search Bar --}}
                    <form method="GET" action="{{ route('transportasi.index') }}"
                          class="bg-white border border-blue-200 p-1.5 rounded-full shadow-md flex items-center max-w-lg mb-6">
                        <div class="pl-4 pr-2 text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="search" name="q" required maxlength="100" aria-label="Cari rute atau halte"
                               placeholder="Cari rute atau halte (contoh: Baleendah, Cicaheum, Alun-alun)..."
                               class="w-full py-2 px-2 text-sm text-slate-800 placeholder-slate-400 focus:outline-none bg-transparent">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-full bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors flex-shrink-0">
                            Cari Rute
                        </button>
                    </form>

                    {{-- Quick Action Pills --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('peta.index') }}"
                           class="px-5 py-2.5 rounded-full bg-amber-400 hover:bg-amber-300 text-slate-950 font-semibold text-sm transition-colors shadow-xs">
                            Buka Peta Laporan
                        </a>
                        @guest
                            <a href="{{ route('guest.laporan.create') }}"
                               class="px-5 py-2.5 rounded-full bg-[#EBF3FF] hover:bg-blue-100 text-[#0052CC] border border-blue-200 font-semibold text-sm transition-colors">
                                + Lapor Masalah Warga
                            </a>
                        @else
                            <a href="{{ auth()->user()->isAdminOrDinas() ? route('admin.dashboard') : route('warga.laporan.create') }}"
                               class="px-5 py-2.5 rounded-full bg-[#EBF3FF] hover:bg-blue-100 text-[#0052CC] border border-blue-200 font-semibold text-sm transition-colors">
                                {{ auth()->user()->isAdminOrDinas() ? 'Buka Dashboard Admin' : '+ Buat Laporan Baru' }}
                            </a>
                        @endguest
                    </div>
                </div>

                {{-- Right: Layered Live Civic Feed Card --}}
                <div class="lg:col-span-5">
                    <div class="bg-white text-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl border border-blue-100">
                        <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-slate-100">
                            <div>
                                <p class="text-sm font-bold text-slate-900">Pantauan Langsung Wilayah</p>
                                <p class="text-xs text-slate-500">Status laporan &amp; trayek aktif hari ini</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/70">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Terhubung
                            </span>
                        </div>

                        <div class="space-y-2.5">
                            @if($liveTransport)
                                @php $trNormal = $liveTransport->status_operasional === 'normal'; @endphp
                                <a href="{{ route('transportasi.show', $liveTransport->id) }}"
                                   class="block p-3.5 rounded-2xl bg-[#F5F8FC] hover:bg-[#EBF3FF] border border-slate-200/60 transition-colors">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-[11px] font-semibold text-[#0052CC] bg-white px-2.5 py-0.5 rounded-full border border-blue-100">
                                            Moda {{ $liveTransport->tipe }}
                                        </span>
                                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $trNormal ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ ucfirst(str_replace('_', ' ', $liveTransport->status_operasional)) }}
                                        </span>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $liveTransport->nama_moda }}</p>
                                    <p class="text-xs text-slate-500 truncate mt-0.5">{{ $liveTransport->rute_asal }} ⇄ {{ $liveTransport->rute_tujuan }}</p>
                                </a>
                            @endif

                            @forelse($liveLaporan as $lv)
                                <a href="{{ route('peta.show', $lv->id) }}"
                                   class="block p-3.5 rounded-2xl bg-[#F5F8FC] hover:bg-[#EBF3FF] border border-slate-200/60 transition-colors">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-[11px] font-medium text-slate-600">
                                            Kec. {{ $lv->wilayah }}
                                        </span>
                                        <x-status-badge :status="$lv->status" class="!px-2.5 !py-0.5 !text-[11px]" />
                                    </div>
                                    <p class="text-sm font-semibold text-slate-900 line-clamp-1">
                                        {{ $lv->judul ?? $lv->kategori?->nama_kategori ?? 'Laporan #' . $lv->id }}
                                    </p>
                                </a>
                            @empty
                                <div class="p-4 rounded-2xl bg-[#F5F8FC] text-center text-xs text-slate-500">
                                    Belum ada laporan terverifikasi.
                                </div>
                            @endforelse
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="text-slate-500">Pemerintah Kab. Bandung</span>
                            <a href="{{ route('peta.index') }}" class="font-semibold text-[#0052CC] hover:underline">Semua titik peta</a>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- Metric Strip Cards (Tactile & Colorful Left Accent) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 border-l-4 border-l-[#0052CC] shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Total Laporan Masuk</p>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">{{ $stats['total_laporan'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 border-l-4 border-l-emerald-500 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Laporan Selesai Ditangani</p>
                <p class="text-2xl sm:text-3xl font-bold text-emerald-600 mt-1">{{ $stats['selesai'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 border-l-4 border-l-amber-500 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Trayek Transportasi Aktif</p>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">{{ $stats['total_moda'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 border-l-4 border-l-sky-500 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Status Armada Operasional</p>
                <div class="flex flex-wrap items-baseline gap-2 mt-1">
                    <span class="text-2xl sm:text-3xl font-bold text-[#0052CC]">{{ $stats['moda_normal'] }}</span>
                    <span class="text-xs text-slate-500">
                        normal
                        @if($stats['moda_terkendala'] > 0)
                            <span class="text-amber-600 font-semibold">· {{ $stats['moda_terkendala'] }} terkendala</span>
                        @endif
                        @if($stats['moda_perbaikan'] > 0)
                            <span class="text-blue-600 font-semibold">· {{ $stats['moda_perbaikan'] }} perbaikan</span>
                        @endif
                        @if($stats['moda_tidak_beroperasi'] > 0)
                            <span class="text-rose-600 font-semibold">· {{ $stats['moda_tidak_beroperasi'] }} tidak beroperasi</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>

    </div>
</section>

{{-- 2. Layanan Utama Kabita (Colorful Icon Badges + Tactile Cards) --}}
<section class="py-10 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-7">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0052CC] mb-1">Akses Cepat</p>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Layanan Utama Kabita</h2>
            </div>
            <p class="text-sm text-slate-500 mt-1 sm:mt-0">Pilih fitur layanan publik yang ingin kamu gunakan</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {{-- Card 1: Lapor Warga --}}
            {{-- Tamu memakai formulir tanpa login; admin/dinas tidak punya akses ke formulir warga. --}}
            @php
                [$tautanLapor, $labelLapor] = match (true) {
                    auth()->guest() => [route('guest.laporan.create'), 'Buat laporan'],
                    auth()->user()->isAdminOrDinas() => [route('admin.dashboard'), 'Kelola laporan'],
                    default => [route('warga.laporan.cepat'), 'Buat laporan'],
                };
            @endphp
            <a href="{{ $tautanLapor }}"
               class="group bg-white rounded-2xl p-6 border border-slate-200/90 hover:border-amber-400 hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200/60 flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 group-hover:text-[#0052CC] transition-colors">Lapor Masalah Warga</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1.5">
                        Kirim laporan jalan rusak, banjir, sampah liar, atau lampu PJU padam beserta foto bukti dan titik lokasi.
                    </p>
                </div>
                <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-[#0052CC]">
                    <span>{{ $labelLapor }}</span>
                </div>
            </a>

            {{-- Card 2: Peta Persebaran --}}
            <a href="{{ route('peta.index') }}"
               class="group bg-white rounded-2xl p-6 border border-slate-200/90 hover:border-[#0052CC] hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[#0052CC] border border-blue-200/60 flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 group-hover:text-[#0052CC] transition-colors">Peta Persebaran</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1.5">
                        Lihat peta interaktif titik-titik masalah wilayah dan filter berdasarkan kategori maupun tingkat keparahan.
                    </p>
                </div>
                <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-[#0052CC]">
                    <span>Jelajahi peta</span>
                </div>
            </a>

            {{-- Card 3: Transportasi Publik --}}
            <a href="{{ route('transportasi.index') }}"
               class="group bg-white rounded-2xl p-6 border border-slate-200/90 hover:border-emerald-500 hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200/60 flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8m-8 4h8m-6 4h4M5 3h14a2 2 0 012 2v11a3 3 0 01-3 3H6a3 3 0 01-3-3V5a2 2 0 012-2zm2 16v2m10-2v2"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 group-hover:text-[#0052CC] transition-colors">Transportasi Publik</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1.5">
                        Informasi rute bus, angkot, dan feeder beserta daftar halte pemberhentian, jadwal, serta tarif resmi.
                    </p>
                </div>
                <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-[#0052CC]">
                    <span>Cek trayek</span>
                </div>
            </a>

            {{-- Card 4: Panduan Layanan --}}
            <a href="{{ route('informasi-layanan.index') }}"
               class="group bg-white rounded-2xl p-6 border border-slate-200/90 hover:border-sky-500 hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 border border-sky-200/60 flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 group-hover:text-[#0052CC] transition-colors">Panduan Layanan</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1.5">
                        Pelajari alur verifikasi laporan dari warga ke dinas terkait serta daftar kategori masalah yang dilayani.
                    </p>
                </div>
                <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-[#0052CC]">
                    <span>Baca panduan</span>
                </div>
            </a>
        </div>
    </div>
</section>

{{-- 3. Alur Singkat Layanan Warga (Visual Step Banner like JAKI) --}}
<section class="py-10 bg-[#F5F8FC] border-y border-slate-200/60">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0052CC] mb-1">Transparan &amp; Terintegrasi</p>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 mb-2">Bagaimana Laporanmu Ditindaklanjuti?</h2>
                <p class="text-sm text-slate-600 leading-relaxed mb-5">
                    Setiap laporan yang masuk melalui Kabita diverifikasi oleh administrator dan diteruskan langsung ke Organisasi Perangkat Daerah (Dinas) Kabupaten Bandung yang berwenang.
                </p>
                <a href="{{ route('informasi-layanan.index') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#0052CC] hover:bg-[#003E99] text-white text-xs font-semibold transition-colors">
                    <span>Pelajari Alur Selengkapnya</span>
                </a>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-[#EBF3FF] text-[#0052CC] font-bold text-xs mb-3">01</span>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Kirim Laporan &amp; Lokasi</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Pilih kategori masalah, tandai titik koordinat di peta, dan unggah foto kondisi lapangan.</p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-amber-50 text-amber-700 font-bold text-xs mb-3">02</span>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Verifikasi &amp; Disposisi Dinas</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Admin memverifikasi laporan lalu meneruskannya ke dinas terkait (DPUTR, DLH, Dishub, atau BPBD).</p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-50 text-emerald-700 font-bold text-xs mb-3">03</span>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Penanganan &amp; Notifikasi</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Petugas menangani masalah di lapangan dan warga menerima notifikasi saat status diperbarui.</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 4. Perkembangan Laporan Warga Terbaru & Rute Transportasi --}}
<section class="py-12 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Laporan Warga Terkini --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0052CC] mb-1">Pantauan Lapangan</p>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Laporan Warga Terkini</h2>
            </div>
            <a href="{{ route('peta.index') }}" class="text-sm font-semibold text-[#0052CC] hover:underline">
                Lihat semua di peta
            </a>
        </div>

        <div data-live-laporan class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-14">
            @forelse($laporanTerbaru as $lap)
                <a href="{{ route('peta.show', $lap->id) }}"
                   class="group bg-white rounded-2xl border border-slate-200/90 hover:border-[#0052CC] hover:shadow-md transition-all overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="h-1.5 w-full {{ $lap->status == 'selesai' ? 'bg-emerald-500' : ($lap->status == 'diproses' ? 'bg-amber-500' : 'bg-[#0052CC]') }}"></div>
                        <div class="p-5">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-xs font-medium text-slate-700 bg-[#F5F8FC] border border-slate-200/70 px-2.5 py-0.5 rounded-full">
                                    {{ $lap->kategori?->ikon }} {{ $lap->kategori?->nama_kategori ?? 'Tanpa Kategori' }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                    {{ $lap->status == 'diverifikasi' ? 'bg-blue-50 text-[#0052CC]' : '' }}
                                    {{ $lap->status == 'diproses' ? 'bg-amber-50 text-amber-700' : '' }}
                                    {{ $lap->status == 'selesai' ? 'bg-emerald-50 text-emerald-700' : '' }}">
                                    {{ $lap->status_label }}
                                </span>
                            </div>
                            <h3 class="font-bold text-slate-900 group-hover:text-[#0052CC] transition-colors text-base mb-1.5 line-clamp-1">
                                {{ $lap->judul ?? $lap->kategori?->nama_kategori ?? 'Laporan #' . $lap->id }}
                            </h3>
                            <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">{{ $lap->deskripsi }}</p>
                        </div>
                    </div>
                    <div class="px-5 py-3 bg-[#F5F8FC] border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                        <span class="font-medium">Kec. {{ $lap->wilayah }}</span>
                        <span class="text-[#0052CC] font-semibold">Detail laporan</span>
                    </div>
                </a>
            @empty
                <div class="col-span-3 text-center py-10 text-slate-400 text-sm bg-[#F5F8FC] rounded-2xl">
                    Belum ada laporan aktif.
                </div>
            @endforelse
        </div>

        {{-- Informasi Rute Transportasi Umum --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0052CC] mb-1">Mobilitas Daerah</p>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Rute Transportasi Publik</h2>
            </div>
            <a href="{{ route('transportasi.index') }}" class="text-sm font-semibold text-[#0052CC] hover:underline">
                Lihat seluruh trayek
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse($transportasiUtama as $tr)
                <a href="{{ route('transportasi.show', $tr->id) }}"
                   class="group bg-white rounded-2xl border border-slate-200/90 hover:border-[#0052CC] hover:shadow-md p-5 flex flex-col justify-between transition-all">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold text-[#0052CC] bg-[#EBF3FF] px-2.5 py-0.5 rounded-full">{{ $tr->tipe }}</span>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $tr->status_operasional === 'normal' ? 'bg-emerald-50 text-emerald-700' : ($tr->status_operasional === 'tidak_beroperasi' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                {{ ucfirst(str_replace('_', ' ', $tr->status_operasional)) }}
                            </span>
                        </div>
                        <h4 class="font-bold text-slate-900 group-hover:text-[#0052CC] transition-colors text-sm mb-1">{{ $tr->nama_moda }}</h4>
                        <p class="text-xs text-slate-500 line-clamp-1 mb-3">{{ $tr->rute_asal }} ⇄ {{ $tr->rute_tujuan }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800">{{ $tr->tarif }}</span>
                        <span class="text-[#0052CC] font-semibold">Lihat halte</span>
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
