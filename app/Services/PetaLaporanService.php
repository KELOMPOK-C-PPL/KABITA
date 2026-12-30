<?php

namespace App\Services;

use App\Models\Laporan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class PetaLaporanService
{
    private const ALLOWED_SEVERITIES = ['rendah', 'sedang', 'tinggi'];

    public function data(Request $request): Collection
    {
        $query = Laporan::with(['kategori', 'user'])
            ->withCount('komentars')
            ->untukPeta();

        $this->applyFilters($query, $request);

        return $query->latest()->get()->map(fn (Laporan $laporan) => $this->marker($laporan));
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('q')) {
            $this->applySearch($query, trim((string) $request->input('q')));
        }

        $this->applyFilter($query, $request, 'status', Laporan::STATUS_PUBLIK, 'status');
        $this->applyFilter($query, $request, 'kategori_id', null, 'kategori_id');
        $this->applyFilter($query, $request, 'wilayah', null, 'wilayah');
        $this->applyFilter($query, $request, 'keparahan', self::ALLOWED_SEVERITIES, 'tingkat_keparahan');
    }

    private function applySearch($query, string $term): void
    {
        $query->where(function ($subQuery) use ($term) {
            foreach (['judul', 'deskripsi', 'wilayah', 'alamat_detail', 'kode_tiket'] as $column) {
                $method = $column === 'judul' ? 'where' : 'orWhere';
                $subQuery->{$method}($column, 'like', "%{$term}%");
            }
        });
    }

    private function applyFilter($query, Request $request, string $input, ?array $allowed, string $column): void
    {
        $value = $request->input($input);
        if ($request->filled($input) && ($allowed === null || in_array($value, $allowed, true))) {
            $query->where($column, $value);
        }
    }

    private function marker(Laporan $laporan): array
    {
        return [
            'id'                => $laporan->id,
            'kode_tiket'        => $laporan->kode_tiket,
            'judul'             => $laporan->judul ?? 'Laporan Masalah #' . $laporan->id,
            'latitude'          => $laporan->latitude,
            'longitude'         => $laporan->longitude,
            'kategori'          => $laporan->kategori->nama_kategori ?? 'Umum',
            'dinas'             => $laporan->kategori->dinas_terkait ?? null,
            'warna'             => $laporan->kategori->warna ?? '#0052CC',
            'ikon'              => $laporan->kategori->ikon ?? '📍',
            'wilayah'           => $laporan->wilayah,
            'alamat_detail'     => $laporan->alamat_detail,
            'deskripsi'         => mb_strlen($laporan->deskripsi) > 120
                ? mb_substr($laporan->deskripsi, 0, 120) . '...'
                : $laporan->deskripsi,
            'status'            => $laporan->status,
            'status_label'      => $laporan->status_label,
            'tindak_lanjut'     => $laporan->tindak_lanjut,
            'tingkat_keparahan' => $laporan->tingkat_keparahan,
            'tanggal'           => $laporan->created_at?->format('d M Y') ?? '-',
            'pelapor'           => $laporan->nama_pelapor_display,
            'foto'              => $laporan->foto ? asset('storage/' . $laporan->foto) : null,
            'url'               => route('peta.show', $laporan->id),
            'komentar_count'    => $laporan->komentars_count,
        ];
    }
}
