<?php

namespace App\Support;

use App\Models\Laporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filter titik laporan pada peta publik. Nilai filter berasal dari URL,
 * jadi yang bukan teks diabaikan dan panjangnya dibatasi.
 */
final class FilterPeta
{
    private const KOLOM_CARI = ['judul', 'deskripsi', 'wilayah', 'alamat_detail', 'kode_tiket'];

    private const KEPARAHAN = ['rendah', 'sedang', 'tinggi'];

    public static function terapkan(Builder $query, Request $request): Builder
    {
        $q = self::nilai($request, 'q');

        return $query
            ->when($q !== '', fn (Builder $b) => $b->cariTeks($q, self::KOLOM_CARI))
            ->where(self::kolomTerpilih($request));
    }

    /** @return array<string, string> kolom yang difilter persis, hanya yang nilainya sah */
    private static function kolomTerpilih(Request $request): array
    {
        $status = self::nilai($request, 'status');
        $keparahan = self::nilai($request, 'keparahan');

        return array_filter([
            'status' => in_array($status, Laporan::STATUS_PUBLIK, true) ? $status : '',
            'kategori_id' => self::nilai($request, 'kategori_id'),
            'wilayah' => self::nilai($request, 'wilayah'),
            'tingkat_keparahan' => in_array($keparahan, self::KEPARAHAN, true) ? $keparahan : '',
        ], fn (string $nilai) => $nilai !== '');
    }

    private static function nilai(Request $request, string $kunci): string
    {
        $nilai = $request->query($kunci);

        return is_string($nilai) ? mb_substr(trim($nilai), 0, 100) : '';
    }

    private function __construct()
    {
    }
}
