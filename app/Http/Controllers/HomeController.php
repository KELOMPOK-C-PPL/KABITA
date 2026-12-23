<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Transportasi;
use App\Models\User;

class HomeController extends Controller
{
    /**
     * Halaman Dashboard Utama Terintegrasi KABITA (FR-5)
     */
    public function index()
    {
        $modaAktif = Transportasi::where('is_active', true);

        $stats = [
            'total_laporan' => Laporan::count(),
            'terverifikasi' => Laporan::whereIn('status', [Laporan::STATUS_DIVERIFIKASI, Laporan::STATUS_DIPROSES, Laporan::STATUS_SELESAI])->count(),
            'diproses'      => Laporan::where('status', Laporan::STATUS_DIPROSES)->count(),
            'selesai'       => Laporan::where('status', Laporan::STATUS_SELESAI)->count(),
            'pending'       => Laporan::where('status', Laporan::STATUS_PENDING)->count(),
            'total_warga'   => User::where('role', 'warga')->count(),
            'total_moda'    => (clone $modaAktif)->count(),
            'moda_normal'   => (clone $modaAktif)->where('status_operasional', 'normal')->count(),
            'moda_terkendala' => (clone $modaAktif)->where('status_operasional', '!=', 'normal')->count(),
        ];

        $laporanTerbaru = Laporan::with(['user', 'kategori'])
            ->whereIn('status', [Laporan::STATUS_DIVERIFIKASI, Laporan::STATUS_DIPROSES, Laporan::STATUS_SELESAI])
            ->latest()
            ->take(6)
            ->get();

        $transportasiUtama = (clone $modaAktif)
            ->orderByRaw("CASE WHEN status_operasional = 'normal' THEN 1 ELSE 0 END")
            ->latest()
            ->take(4)
            ->get();

        // Data untuk kartu "live" di hero (FR-5): diambil dari data asli, bukan teks statis
        $liveLaporan   = $laporanTerbaru->take(2);
        $liveTransport = $transportasiUtama->first();

        $kategoris = Kategori::all();

        return view('welcome', compact('stats', 'laporanTerbaru', 'transportasiUtama', 'kategoris', 'liveLaporan', 'liveTransport'));
    }
}
