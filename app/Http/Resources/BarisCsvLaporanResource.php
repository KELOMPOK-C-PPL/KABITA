<?php

namespace App\Http\Resources;

use App\Support\CsvSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Satu baris laporan pada berkas ekspor CSV (FR-31).
 * Urutan isi toArray() harus sama dengan JUDUL_KOLOM.
 */
class BarisCsvLaporanResource extends JsonResource
{
    public const JUDUL_KOLOM = [
        'ID Laporan', 'Judul Laporan', 'Kategori', 'Pelapor', 'Email Pelapor', 'Wilayah',
        'Latitude', 'Longitude', 'Tingkat Keparahan', 'Status Penanganan',
        'Tindak Lanjut / Catatan', 'Tanggal Lapor', 'Tanggal Selesai',
    ];

    public function toArray(Request $request): array
    {
        return array_merge($this->pelaporan(), $this->penanganan());
    }

    private function pelaporan(): array
    {
        return [
            $this->id,
            CsvSanitizer::cell($this->judul ?? 'Laporan #' . $this->id),
            CsvSanitizer::cell($this->kategori->nama_kategori ?? '-'),
            CsvSanitizer::cell($this->nama_pelapor_display),
            CsvSanitizer::cell($this->user->email ?? '-'),
            CsvSanitizer::cell($this->wilayah),
            $this->latitude,
            $this->longitude,
        ];
    }

    private function penanganan(): array
    {
        $catatan = $this->tindak_lanjut ?? ($this->verifikasi->alasan_penolakan ?? '-');
        $selesai = $this->isSelesai() ? $this->tanggal_selesai : null;

        return [
            ucfirst($this->tingkat_keparahan),
            $this->status_label,
            CsvSanitizer::cell($catatan),
            $this->created_at->format('Y-m-d H:i:s'),
            $selesai?->format('Y-m-d H:i:s') ?? '-',
        ];
    }
}
