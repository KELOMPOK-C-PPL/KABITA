<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Transportasi;
use App\Models\Wilayah;

class InformasiLayananController extends Controller
{
    /**
     * Menampilkan panduan layanan pelaporan dan transportasi umum (FR-32 / SCRUM-51)
     */
    public function index()
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $totalWilayah = Wilayah::count();
        $totalModa = Transportasi::where('is_active', true)->count();
        $totalLaporanAktif = Laporan::whereIn('status', ['diverifikasi', 'diproses', 'selesai'])->count();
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
