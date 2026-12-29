<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Support\CsvSanitizer;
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

        $query = Laporan::with(['user', 'kategori', 'verifikasi'])
            ->untukInstansi(Auth::user());

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%")
                    ->orWhere('wilayah', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }
        if ($request->filled('wilayah')) {
            $query->where('wilayah', $request->wilayah);
        }

        $laporans = $query->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($laporans) {
            $output = fopen('php://output', 'w');
            // Menulis BOM agar UTF-8 terbaca dengan baik di Microsoft Excel
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header kolom
            fputcsv($output, [
                'ID Laporan',
                'Judul Laporan',
                'Kategori',
                'Pelapor',
                'Email Pelapor',
                'Wilayah',
                'Latitude',
                'Longitude',
                'Tingkat Keparahan',
                'Status Penanganan',
                'Tindak Lanjut / Catatan',
                'Tanggal Lapor',
                'Tanggal Selesai',
            ], ',', '"', '');

            foreach ($laporans as $item) {
                fputcsv($output, [
                    $item->id,
                    CsvSanitizer::cell($item->judul ?? 'Laporan #' . $item->id),
                    CsvSanitizer::cell($item->kategori->nama_kategori ?? '-'),
                    CsvSanitizer::cell($item->user->name ?? '-'),
                    CsvSanitizer::cell($item->user->email ?? '-'),
                    CsvSanitizer::cell($item->wilayah),
                    $item->latitude,
                    $item->longitude,
                    ucfirst($item->tingkat_keparahan),
                    $item->status_label,
                    CsvSanitizer::cell($item->tindak_lanjut ?? ($item->verifikasi->alasan_penolakan ?? '-')),
                    $item->created_at->format('Y-m-d H:i:s'),
                    $item->isSelesai() && $item->tanggal_selesai ? $item->tanggal_selesai->format('Y-m-d H:i:s') : '-',
                    // Escape kosong: tanda kutip selalu digandakan sehingga isi sel
                    // tidak bisa "keluar" menjadi sel rumus baru di spreadsheet.
                ], ',', '"', '');
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
