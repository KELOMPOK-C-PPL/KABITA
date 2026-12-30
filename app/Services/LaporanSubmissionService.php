<?php

namespace App\Services;

use App\Models\Laporan;
use Illuminate\Http\UploadedFile;

final class LaporanSubmissionService
{
    public function __construct(
        private readonly LaporanFotoService $fotoService,
        private readonly LaporanStatusService $statusService,
    ) {
    }

    public function reportAttributes(array $validated): array
    {
        return [
            'kategori_id'       => $validated['kategori_id'],
            'judul'             => $validated['judul'],
            'latitude'          => $validated['latitude'],
            'longitude'         => $validated['longitude'],
            'wilayah'           => $validated['wilayah'],
            'alamat_detail'     => $validated['alamat_detail'] ?? null,
            'deskripsi'         => $validated['deskripsi'],
            'tingkat_keparahan' => $validated['tingkat_keparahan'] ?? 'sedang',
        ];
    }

    public function create(array $attributes, ?UploadedFile $foto = null): Laporan
    {
        $attributes['kode_tiket'] ??= Laporan::generateKodeTiket();
        $attributes['foto'] = $this->fotoService->upload($foto);
        $attributes['status'] ??= Laporan::STATUS_PENDING;

        $laporan = Laporan::create($attributes);
        $this->statusService->recordInitial($laporan);

        return $laporan;
    }
}
