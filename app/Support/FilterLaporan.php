<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filter daftar laporan admin/dinas. Dipakai halaman Semua Laporan dan ekspor CSV
 * agar isi berkas selalu sama dengan yang tampil di layar.
 */
final class FilterLaporan
{
    private const KOLOM_CARI = ['judul', 'deskripsi', 'wilayah', 'kode_tiket', 'nama_pelapor'];

    public static function terapkan(Builder $query, Request $request): Builder
    {
        // Parameter berbentuk array ditolak di sini agar tidak memicu error 500
        $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:30',
            'kategori_id' => 'nullable|integer',
            'wilayah' => 'nullable|string|max:255',
            'tipe_pelapor' => 'nullable|string|max:10',
        ]);

        return self::kolomPersis(self::tipePelapor(self::cari($query, $request), $request), $request);
    }

    private static function cari(Builder $query, Request $request): Builder
    {
        return $query->when(
            $request->filled('q'),
            fn (Builder $b) => $b->cariTeks($request->q, self::KOLOM_CARI)
        );
    }

    private static function tipePelapor(Builder $query, Request $request): Builder
    {
        return match ($request->tipe_pelapor) {
            'tamu' => $query->whereNull('user_id'),
            'warga' => $query->whereNotNull('user_id'),
            default => $query,
        };
    }

    private static function kolomPersis(Builder $query, Request $request): Builder
    {
        foreach (['status', 'kategori_id', 'wilayah'] as $kolom) {
            if ($request->filled($kolom)) {
                $query->where($kolom, $request->input($kolom));
            }
        }

        return $query;
    }

    private function __construct()
    {
    }
}
