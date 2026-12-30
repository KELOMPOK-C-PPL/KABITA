<?php

namespace App\Services;

use App\Models\Laporan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class LaporanFotoService
{
    public function upload(?UploadedFile $file, ?string $existingPath = null): ?string
    {
        if (! $file) {
            return $existingPath;
        }

        if ($existingPath) {
            Storage::disk(Laporan::FOTO_DISK)->delete($existingPath);
        }

        return $file->store(Laporan::FOTO_DIR, Laporan::FOTO_DISK);
    }

    public function uploadPenyelesaian(?UploadedFile $file, ?string $existingPath = null): ?string
    {
        if (! $file) {
            return $existingPath;
        }

        if ($existingPath) {
            Storage::disk(Laporan::FOTO_DISK)->delete($existingPath);
        }

        return $file->store(Laporan::FOTO_PENYELESAIAN_DIR, Laporan::FOTO_DISK);
    }

    public function deleteLaporanFiles(Laporan $laporan): void
    {
        foreach ([$laporan->foto, $laporan->foto_penyelesaian] as $path) {
            if ($path) {
                Storage::disk(Laporan::FOTO_DISK)->delete($path);
            }
        }
    }
}
