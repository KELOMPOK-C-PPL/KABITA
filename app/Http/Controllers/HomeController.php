<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Transportasi;
use App\Support\KabupatenBandung;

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
            'selesai'       => Laporan::where('status', Laporan::STATUS_SELESAI)->count(),
            'total_moda'    => (int) $modaPerStatus->sum(),
            'moda_normal'   => (int) $modaPerStatus->get('normal', 0),
            'moda_terkendala' => (int) $modaPerStatus->get('terkendala', 0),
            'moda_perbaikan' => (int) $modaPerStatus->get('perbaikan', 0),
            'moda_tidak_beroperasi' => (int) $modaPerStatus->get('tidak_beroperasi', 0),
        ];

        // Hanya laporan yang juga bisa dibuka di peta publik, agar tautannya tidak 404.
        // Data pelapor tidak ikut dimuat karena tidak ditampilkan di beranda.
        $laporanTerbaru = Laporan::with('kategori')
            ->whereIn('status', Laporan::STATUS_PUBLIK)
            ->whereIn('wilayah', KabupatenBandung::kecamatan())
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

        return view('welcome', compact('stats', 'laporanTerbaru', 'transportasiUtama', 'liveLaporan', 'liveTransport'));
    }
}
