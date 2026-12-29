<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Transportasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class HomeController extends Controller
{
    /**
     * Halaman Dashboard Utama Terintegrasi KABITA (FR-5)
     */
    public function index()
    {
        $laporanTerbaru = $this->laporanTerbaru();
        $transportasiUtama = $this->transportasiUtama();

        return view('welcome', [
            'stats' => $this->statistik(),
            'laporanTerbaru' => $laporanTerbaru,
            'transportasiUtama' => $transportasiUtama,
            // Data untuk kartu "live" di hero (FR-5): diambil dari data asli, bukan teks statis
            'liveLaporan' => $laporanTerbaru->take(2),
            'liveTransport' => $transportasiUtama->first(),
        ]);
    }

    private function statistik(): array
    {
        // Jumlah moda aktif per status operasional, cukup satu query.
        $modaPerStatus = $this->modaAktif()
            ->selectRaw('status_operasional, COUNT(*) as jumlah')
            ->groupBy('status_operasional')
            ->pluck('jumlah', 'status_operasional');

        $stats = [
            'total_laporan' => Laporan::count(),
            'selesai' => Laporan::where('status', Laporan::STATUS_SELESAI)->count(),
            'total_moda' => (int) $modaPerStatus->sum(),
        ];

        foreach (['normal', 'terkendala', 'perbaikan', 'tidak_beroperasi'] as $status) {
            $stats['moda_' . $status] = (int) $modaPerStatus->get($status, 0);
        }

        return $stats;
    }

    /**
     * Hanya laporan yang juga bisa dibuka di peta publik, agar tautannya tidak 404.
     * Data pelapor tidak ikut dimuat karena tidak ditampilkan di beranda.
     */
    private function laporanTerbaru(): Collection
    {
        return Laporan::with('kategori')->tayangPublik()->latest()->take(6)->get();
    }

    private function transportasiUtama(): Collection
    {
        return $this->modaAktif()
            ->orderByRaw("CASE WHEN status_operasional = 'normal' THEN 1 ELSE 0 END")
            ->latest()
            ->take(4)
            ->get();
    }

    private function modaAktif(): Builder
    {
        return Transportasi::where('is_active', true);
    }
}
