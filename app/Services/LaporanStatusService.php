<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Notifikasi;
use App\Models\Verifikasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

final class LaporanStatusService
{
    public function __construct(private readonly LaporanFotoService $fotoService)
    {
    }

    public function recordInitial(Laporan $laporan): void
    {
        $this->recordStatusLog($laporan, null, Laporan::STATUS_PENDING, 'Laporan diterima sistem');
    }

    public function approve(Laporan $laporan, string $tindakLanjut): void
    {
        $statusLama = $laporan->status;
        $this->syncVerifikasi($laporan, Laporan::STATUS_DIVERIFIKASI);
        $laporan->update([
            'status'          => Laporan::STATUS_DIVERIFIKASI,
            'tindak_lanjut'   => $tindakLanjut,
            'tanggal_selesai' => null,
        ]);
        $this->recordStatusLog($laporan, $statusLama, Laporan::STATUS_DIVERIFIKASI, $tindakLanjut);
        $this->notifyReporter($laporan, 'Laporan Berhasil Diverifikasi', $this->formatLabel($laporan) . ' telah disetujui dan dipublikasikan.');
    }

    public function reject(Laporan $laporan, string $alasan): void
    {
        $statusLama = $laporan->status;
        $this->syncVerifikasi($laporan, Laporan::STATUS_DITOLAK, $alasan);
        $laporan->update([
            'status'          => Laporan::STATUS_DITOLAK,
            'tindak_lanjut'   => $alasan,
            'tanggal_selesai' => null,
        ]);
        $this->recordStatusLog($laporan, $statusLama, Laporan::STATUS_DITOLAK, $alasan);
        $this->notifyReporter($laporan, 'Laporan Ditolak', $this->formatLabel($laporan) . ' ditolak dengan alasan: ' . $alasan);
    }

    public function update(Laporan $laporan, string $status, ?string $tindakLanjut, ?UploadedFile $fotoPenyelesaian = null): void
    {
        $statusLama = $laporan->status;
        $tanggalSelesai = $status === Laporan::STATUS_SELESAI
            ? (($laporan->isSelesai() ? $laporan->tanggal_selesai : null) ?? now())
            : null;

        $laporan->update([
            'status'            => $status,
            'tindak_lanjut'     => $tindakLanjut,
            'tanggal_selesai'   => $tanggalSelesai,
            'foto_penyelesaian' => $this->fotoService->uploadPenyelesaian($fotoPenyelesaian, $laporan->foto_penyelesaian),
        ]);

        $isDitolak = $status === Laporan::STATUS_DITOLAK;
        $this->syncVerifikasi(
            $laporan,
            $isDitolak ? Laporan::STATUS_DITOLAK : Laporan::STATUS_DIVERIFIKASI,
            $isDitolak ? $tindakLanjut : null
        );
        $this->recordStatusLog($laporan, $statusLama, $status, $tindakLanjut);

        $label = $this->statusLabel($status);
        $message = $this->formatLabel($laporan, 'Laporan #') . " statusnya kini {$label}";
        if ($tindakLanjut) {
            $message .= '. Catatan: ' . $tindakLanjut;
        }
        $this->notifyReporter($laporan, 'Status Laporan: ' . $label, $message);
    }

    private function recordStatusLog(Laporan $laporan, ?string $statusDari, string $statusKe, ?string $catatan): void
    {
        LaporanStatusLog::create([
            'laporan_id'  => $laporan->id,
            'changed_by'  => Auth::id(),
            'status_dari' => $statusDari,
            'status_ke'   => $statusKe,
            'catatan'     => $catatan,
        ]);
    }

    private function syncVerifikasi(Laporan $laporan, string $status, ?string $alasan = null): void
    {
        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status'             => $status,
                'alasan_penolakan'   => $alasan,
                'tanggal_verifikasi' => now(),
            ]
        );
    }

    private function notifyReporter(Laporan $laporan, string $judul, string $pesan): void
    {
        if ($laporan->user_id) {
            Notifikasi::create([
                'user_id'    => $laporan->user_id,
                'laporan_id' => $laporan->id,
                'judul'      => $judul,
                'pesan'      => $pesan,
            ]);
        }
    }

    private function formatLabel(Laporan $laporan, string $fallbackPrefix = 'Masalah #'): string
    {
        return 'Laporan "' . ($laporan->judul ?? $fallbackPrefix . $laporan->id) . '"';
    }

    private function statusLabel(string $status): string
    {
        return [
            Laporan::STATUS_DIVERIFIKASI => 'Terverifikasi',
            Laporan::STATUS_DIPROSES     => 'Sedang Diproses / Ditindaklanjuti',
            Laporan::STATUS_SELESAI      => 'Selesai Ditangani',
            Laporan::STATUS_DITOLAK      => 'Ditolak',
            Laporan::STATUS_PENDING      => 'Menunggu Verifikasi',
        ][$status] ?? $status;
    }
}
