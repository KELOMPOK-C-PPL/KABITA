<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Bentuk satu titik laporan yang dikirim ke peta publik (FR-17, FR-19).
 */
class TitikPetaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return array_merge(
            $this->identitas($request),
            $this->kategoriTitik(),
            $this->lokasi(),
            $this->penanganan(),
        );
    }

    private function identitas(Request $request): array
    {
        $deskripsi = (string) $this->deskripsi;

        return [
            'id' => $this->id,
            'kode_tiket' => $this->bolehLihatTiket($request) ? $this->kode_tiket : null,
            'judul' => $this->judul ?? 'Laporan Masalah #' . $this->id,
            'deskripsi' => mb_strlen($deskripsi) > 120 ? Str::substr($deskripsi, 0, 120) . '...' : $this->deskripsi,
            'tanggal' => $this->created_at?->format('d M Y') ?? '-',
            'pelapor' => $this->nama_pelapor_display,
            'foto' => $this->foto ? asset('storage/' . $this->foto) : null,
            'url' => route('peta.show', $this->id),
            'komentar_count' => $this->komentars_count,
        ];
    }

    private function kategoriTitik(): array
    {
        $kategori = $this->kategori;

        return [
            'kategori' => $kategori->nama_kategori ?? 'Umum',
            'dinas' => $kategori->dinas_terkait ?? null,
            'warna' => $kategori->warna ?? '#0052CC',
            'ikon' => $kategori->ikon ?? '📍',
        ];
    }

    private function lokasi(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'wilayah' => $this->wilayah,
            'alamat_detail' => $this->alamat_detail,
        ];
    }

    private function penanganan(): array
    {
        return [
            'status' => $this->status,
            'status_label' => $this->status_label,
            'tindak_lanjut' => $this->tindak_lanjut,
            'tingkat_keparahan' => $this->tingkat_keparahan,
        ];
    }

    /** Kode tiket hanya untuk pemilik laporan, admin, atau dinas. */
    private function bolehLihatTiket(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && ($user->id === $this->user_id || $user->isAdminOrDinas());
    }
}
