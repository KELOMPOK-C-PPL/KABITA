<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BarisCsvLaporanResource;
use App\Models\Laporan;
use App\Support\FilterLaporan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportLaporanController extends Controller
{
    /**
     * Mengekspor data laporan ke format CSV (FR-31)
     */
    public function export(Request $request): StreamedResponse
    {
        $fileName = 'laporan_kabita_' . date('Y-m-d_His') . '.csv';

        $query = Laporan::with(['user', 'kategori', 'verifikasi'])->untukInstansi(Auth::user());
        $laporans = FilterLaporan::terapkan($query, $request)->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = fn () => $this->tulisCsv($laporans);

        return response()->stream($callback, 200, $headers);
    }

    private function tulisCsv(Collection $laporans): void
    {
        $output = fopen('php://output', 'w');
        // Menulis BOM agar UTF-8 terbaca dengan baik di Microsoft Excel
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        $baris = BarisCsvLaporanResource::collection($laporans)->resolve();

        foreach ([BarisCsvLaporanResource::JUDUL_KOLOM, ...$baris] as $kolom) {
            // Escape kosong: tanda kutip selalu digandakan sehingga isi sel
            // tidak bisa "keluar" menjadi sel rumus baru di spreadsheet.
            fputcsv($output, $kolom, ',', '"', '');
        }

        fclose($output);
    }
}
