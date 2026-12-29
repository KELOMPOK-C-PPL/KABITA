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

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%")
                    ->orWhere('wilayah', 'like', "%{$q}%")
                    ->orWhere('kode_tiket', 'like', "%{$q}%")
                    ->orWhere('nama_pelapor', 'like', "%{$q}%");
            });
        }

        if ($request->tipe_pelapor === 'tamu') {
            $query->whereNull('user_id');
        } elseif ($request->tipe_pelapor === 'warga') {
            $query->whereNotNull('user_id');
        }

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
