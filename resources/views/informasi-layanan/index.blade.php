@extends('layouts.app')

@section('title', 'Informasi & Panduan Layanan')

@section('content')
<div class="py-8 sm:py-10 bg-[#F8FAFC] min-h-screen">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="bg-[#EEF5FF] rounded-[28px] px-6 py-8 sm:px-10 sm:py-10 mb-8 border border-blue-100">
            <p class="text-sm font-medium text-[#0052CC] mb-1.5">
                Kabupaten Bandung Informasi Transformasi dan Aspirasi
            </p>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Panduan Penggunaan Layanan KABITA
            </h1>
            <p class="mt-2.5 text-sm sm:text-base text-slate-600 max-w-2xl leading-relaxed">
                Informasi tata cara pelaporan masalah lingkungan dan fasilitas publik serta panduan pemantauan transportasi umum di wilayah Kabupaten Bandung.
            </p>

            {{-- Ringkasan Cakupan Layanan --}}
            <div class="mt-6 flex flex-wrap gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-xs font-semibold text-slate-700 border border-blue-100 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-[#0052CC]"></span>
                    {{ $kategoris->count() }} Kategori Masalah
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-xs font-semibold text-slate-700 border border-blue-100 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ $totalWilayah }} Wilayah Kecamatan
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-xs font-semibold text-slate-700 border border-blue-100 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    {{ $totalModa }} Rute Transportasi Aktif
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white text-xs font-semibold text-slate-700 border border-blue-100 shadow-2xs">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    {{ $totalLaporanAktif ?? 0 }} Laporan Dipublikasikan ({{ $totalLaporanTuntas ?? 0 }} Tuntas)
                </span>
            </div>
        </div>

        <div class="space-y-8">
            {{-- Bagian 1: Alur Pelaporan Masalah --}}
            <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-100">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-[#EBF3FF] text-[#0052CC] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 010 3.46" />
                        </svg>
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900">1. Alur Pelaporan Masalah Wilayah</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 sm:gap-5">
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col">
                        <div class="w-8 h-8 rounded-full bg-[#0052CC] text-white font-bold text-sm flex items-center justify-center mb-3">1</div>
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Lapor Cepat / Masuk Akun</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Masyarakat dapat langsung melapor melalui fitur <strong>Lapor Cepat</strong> tanpa login, atau masuk akun warga untuk memantau riwayat laporan di dasbor.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col">
                        <div class="w-8 h-8 rounded-full bg-[#0052CC] text-white font-bold text-sm flex items-center justify-center mb-3">2</div>
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Pengisian &amp; Kode Tiket</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Isi judul, pilih kategori dan kecamatan, tulis deskripsi, tandai titik di peta, serta unggah foto bukti (wajib) untuk memperoleh <strong>Kode Tiket</strong> laporan.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col">
                        <div class="w-8 h-8 rounded-full bg-[#0052CC] text-white font-bold text-sm flex items-center justify-center mb-3">3</div>
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Verifikasi Administrator</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Petugas memeriksa validitas laporan masuk untuk diverifikasi dan diteruskan ke instansi atau dinas terkait di Kabupaten Bandung.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col">
                        <div class="w-8 h-8 rounded-full bg-[#0052CC] text-white font-bold text-sm flex items-center justify-center mb-3">4</div>
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Tindak Lanjut &amp; Selesai</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Dinas terkait melakukan penanganan lapangan dan memperbarui status hingga selesai. Perkembangannya dapat dipantau lewat <strong>Lacak Laporan</strong> dengan Kode Tiket, serta di Peta Persebaran setelah terverifikasi.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Bagian 2: Kategori Permasalahan --}}
            <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-100">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-[#EBF3FF] text-[#0052CC] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                        </svg>
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900">2. Kategori Permasalahan yang Dilayani</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach($kategoris as $k)
                        <div class="p-4 rounded-2xl border border-slate-100 bg-slate-50/70 flex items-start gap-3">
                            <span class="text-2xl p-2 rounded-xl bg-white border border-slate-100 shadow-2xs flex-shrink-0">{{ $k->ikon }}</span>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900">{{ $k->nama_kategori }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5 leading-snug">
                                    {{ $k->dinas_terkait ?? 'Instansi Teknis Kabupaten Bandung' }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Bagian 3: Panduan Pemantauan Transportasi --}}
            <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-100">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                        </svg>
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900">3. Panduan Pemantauan Transportasi Umum</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 text-sm text-slate-600">
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100">
                        <h3 class="font-bold text-slate-900 mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#0052CC]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            <span>Cari Rute Asal - Tujuan</span>
                        </h3>
                        <p class="text-xs leading-relaxed">
                            Gunakan kotak pencarian pada menu Transportasi untuk mencari rute perjalanan berdasarkan titik awal, tujuan, nama halte, atau jenis moda kendaraan.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100">
                        <h3 class="font-bold text-slate-900 mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                            <span>Status Kondisi Operasional</span>
                        </h3>
                        <p class="text-xs leading-relaxed">
                            Setiap trayek dilengkapi label status operasional: <span class="text-emerald-600 font-semibold">Normal</span>, <span class="text-amber-600 font-semibold">Terkendala</span>, <span class="text-blue-600 font-semibold">Perbaikan</span>, atau <span class="text-rose-600 font-semibold">Tidak Beroperasi</span>.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100">
                        <h3 class="font-bold text-slate-900 mb-2 flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Cek Halte &amp; Jadwal</span>
                        </h3>
                        <p class="text-xs leading-relaxed">
                            Klik detail trayek untuk melihat urutan titik pemberhentian halte yang dilintasi armada beserta estimasi jadwal operasional.
                        </p>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('guest.laporan.create') }}"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-900 text-sm font-semibold transition-colors">
                        <span>Buat Laporan Cepat</span>
                    </a>
                    <a href="{{ route('guest.laporan.lacak') }}"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors">
                        <span>Lacak Laporan</span>
                    </a>
                    <a href="{{ route('peta.index') }}"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#EBF3FF] hover:bg-blue-100 text-[#0052CC] text-sm font-semibold transition-colors">
                        <span>Buka Peta Persebaran</span>
                    </a>
                    <a href="{{ route('transportasi.index') }}"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white text-sm font-semibold transition-colors">
                        <span>Akses Dasbor Transportasi Sekarang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </div>

            {{-- Bagian 4: Pertanyaan Umum (FAQ) Layanan Kabita --}}
            <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-100">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-[#EBF3FF] text-[#0052CC] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                        </svg>
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900">4. Pertanyaan Umum (FAQ) Layanan KABITA</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100">
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Apakah melapor masalah harus login terlebih dahulu?</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Tidak wajib. Pengunjung dapat langsung mengirim laporan lewat menu <strong>Lapor Cepat</strong> tanpa akun dan memperoleh <strong>Kode Tiket</strong> unik untuk referensi laporan.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100">
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Bagaimana cara memantau status laporan saya?</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Buka menu <a href="{{ route('guest.laporan.lacak') }}" class="text-[#0052CC] font-semibold hover:underline">Lacak Laporan</a> lalu masukkan Kode Tiket. Laporan yang sudah diverifikasi juga tampil di <a href="{{ route('peta.index') }}" class="text-[#0052CC] font-semibold hover:underline">Peta Laporan</a>.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100">
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Apa saja yang wajib diisi pada Lapor Cepat?</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Judul (minimal 5 karakter), kategori, deskripsi (minimal 10 karakter), kecamatan, titik lokasi di peta, dan foto bukti. Nama serta kontak pelapor boleh dikosongkan.
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100">
                        <h3 class="font-bold text-sm text-slate-900 mb-1.5">Foto seperti apa yang dapat diunggah?</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Berkas JPG, PNG, atau WebP berukuran maksimal 5 MB yang memperlihatkan kondisi masalah di lokasi.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
