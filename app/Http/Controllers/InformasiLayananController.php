<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Transportasi;
use App\Support\KabupatenBandung;

class InformasiLayananController extends Controller
{
    /**
     * Menampilkan panduan layanan pelaporan dan transportasi umum (FR-32 / SCRUM-51)
     */
    public function index()
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        // Cakupan layanan mengikuti daftar kecamatan pada formulir laporan, bukan isi tabel master wilayah.
        $totalWilayah = count(KabupatenBandung::kecamatan());
        $totalModa = Transportasi::where('is_active', true)->count();
        $totalLaporanAktif = Laporan::whereIn('status', Laporan::STATUS_PUBLIK)->count();
        $totalLaporanTuntas = Laporan::where('status', 'selesai')->count();

        return view('informasi-layanan.index', compact(
            'kategoris',
            'totalWilayah',
            'totalModa',
            'totalLaporanAktif',
            'totalLaporanTuntas'
        ));
    }
}
