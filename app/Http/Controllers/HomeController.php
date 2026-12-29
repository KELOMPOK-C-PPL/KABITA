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

        // Jumlah moda aktif per status operasional, cukup satu query.
        $modaPerStatus = (clone $modaAktif)
            ->selectRaw('status_operasional, COUNT(*) as jumlah')
            ->groupBy('status_operasional')
            ->pluck('jumlah', 'status_operasional');

        $stats = [
            'total_laporan' => Laporan::count(),
            'terverifikasi' => Laporan::whereIn('status', Laporan::STATUS_PUBLIK)->count(),
            'diproses'      => Laporan::where('status', Laporan::STATUS_DIPROSES)->count(),
            'selesai'       => Laporan::where('status', Laporan::STATUS_SELESAI)->count(),
            'pending'       => Laporan::where('status', Laporan::STATUS_PENDING)->count(),
            'total_warga'   => User::where('role', 'warga')->count(),
            'total_moda'    => (int) $modaPerStatus->sum(),
            'moda_normal'   => (int) $modaPerStatus->get('normal', 0),
            'moda_terkendala' => (int) $modaPerStatus->get('terkendala', 0),
            'moda_perbaikan' => (int) $modaPerStatus->get('perbaikan', 0),
            'moda_tidak_beroperasi' => (int) $modaPerStatus->get('tidak_beroperasi', 0),
        ];

        $laporanTerbaru = Laporan::with(['user', 'kategori'])
            ->whereIn('status', Laporan::STATUS_PUBLIK)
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
