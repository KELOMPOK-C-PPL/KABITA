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
