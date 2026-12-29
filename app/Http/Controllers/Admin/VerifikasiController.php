<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Notifikasi;
use App\Models\Verifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class VerifikasiController extends Controller
{
    private const ROUTE_ANTRIAN = 'admin.antrian';
    private const ROUTE_PERMOHONAN_HAPUS = 'admin.permohonan-hapus';
    private const MSG_SUDAH_DIPROSES = 'Laporan ini sudah diproses.';
    private const MSG_TIDAK_MENGHAPUS = 'Laporan ini tidak sedang dalam permohonan penghapusan.';

    private function authorizeDinasScope(Laporan $laporan): void
    {
        $user = Auth::user();

        if ($user && $user->isDinas()) {
            // Jika dinas tidak memiliki instansi terdaftar, tolak semua akses
            if (! $user->instansi) {
                abort(403, 'Akun dinas Anda belum memiliki instansi terdaftar. Hubungi administrator.');
            }

            // Pastikan laporan masuk dalam kategori yang menjadi wewenang instansi ini
            $laporan->loadMissing('kategori');
            if ($laporan->kategori?->dinas_terkait !== $user->instansi) {
                abort(403, 'Laporan ini bukan wewenang instansi ' . $user->instansi . '.');
            }
        }
    }

    private function recordStatusLog(Laporan $laporan, ?string $statusDari, string $statusKe, ?string $catatan = null): void
    {
        LaporanStatusLog::create([
            'laporan_id'  => $laporan->id,
            'changed_by'  => Auth::id(),
            'status_dari' => $statusDari,
            'status_ke'   => $statusKe,
            'catatan'     => $catatan,
        ]);
    }

    private function syncVerifikasi(Laporan $laporan, string $status, ?string $alasanPenolakan = null): void
    {
        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status'             => $status,
                'alasan_penolakan'   => $alasanPenolakan,
                'tanggal_verifikasi' => now(),
            ]
        );
    }

    private function formatLaporanLabel(Laporan $laporan, string $fallbackPrefix = 'Masalah #'): string
    {
        return 'Laporan "' . ($laporan->judul ?? $fallbackPrefix . $laporan->id) . '"';
    }

    private function notifyReporter(Laporan $laporan, string $judul, string $pesan): void
    {
        if (! $laporan->user_id) {
            return;
        }

        Notifikasi::create([
            'user_id'    => $laporan->user_id,
            'laporan_id' => $laporan->id,
            'judul'      => $judul,
            'pesan'      => $pesan,
        ]);
    }

    private function deleteLaporanFiles(Laporan $laporan): void
    {
        foreach ([$laporan->foto, $laporan->foto_penyelesaian] as $file) {
            if ($file) {
                Storage::disk(Laporan::FOTO_DISK)->delete($file);
            }
        }
    }

    private function redirectAfterUpdate(Request $request, string $pesanSukses): RedirectResponse
    {
        if ($request->filled('redirect_to')) {
            return redirect($request->redirect_to)->with('success', $pesanSukses);
        }

        return redirect()->route(self::ROUTE_ANTRIAN)->with('success', $pesanSukses);
    }

    public function approve(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorizeDinasScope($laporan);

        if (! $laporan->isPending()) {
            return back()->with('error', self::MSG_SUDAH_DIPROSES);
        }

        $statusLama = $laporan->status;
        $tindakLanjut = $request->tindak_lanjut ?? 'Laporan telah diverifikasi oleh administrator dan diteruskan ke dinas terkait.';

        $this->syncVerifikasi($laporan, Laporan::STATUS_DIVERIFIKASI);

        $laporan->update([
            'status'          => Laporan::STATUS_DIVERIFIKASI,
            'tindak_lanjut'   => $tindakLanjut,
            'tanggal_selesai' => null,
        ]);

        $this->recordStatusLog($laporan, $statusLama, Laporan::STATUS_DIVERIFIKASI, $tindakLanjut);

        $this->notifyReporter(
            $laporan,
            'Laporan Berhasil Diverifikasi',
            $this->formatLaporanLabel($laporan) . ' telah disetujui dan dipublikasikan.'
        );

        return redirect()->route(self::ROUTE_ANTRIAN)
            ->with('success', 'Laporan berhasil diverifikasi dan dipublikasikan.');
    }

    public function reject(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorizeDinasScope($laporan);

        $validated = $request->validate([
            'tindak_lanjut' => 'required|string|min:10|max:1000',
        ], [
            'tindak_lanjut.required' => 'Alasan penolakan wajib diisi saat menolak laporan.',
            'tindak_lanjut.min'      => 'Alasan penolakan minimal 10 karakter.',
        ]);

        if (! $laporan->isPending()) {
            return back()->with('error', self::MSG_SUDAH_DIPROSES);
        }

        $statusLama = $laporan->status;
        $alasan = $validated['tindak_lanjut'];

        $this->syncVerifikasi($laporan, Laporan::STATUS_DITOLAK, $alasan);

        $laporan->update([
            'status'          => Laporan::STATUS_DITOLAK,
            'tindak_lanjut'   => $alasan,
            'tanggal_selesai' => null,
        ]);

        $this->recordStatusLog($laporan, $statusLama, Laporan::STATUS_DITOLAK, $alasan);

        $this->notifyReporter(
            $laporan,
            'Laporan Ditolak',
            $this->formatLaporanLabel($laporan) . ' ditolak dengan alasan: ' . $alasan
        );

        return redirect()->route(self::ROUTE_ANTRIAN)
            ->with('success', 'Laporan telah ditolak.');
    }

    /**
     * Memperbarui status penanganan dan mencatat tindak lanjut laporan (FR-14, FR-15)
     */
    public function updateStatus(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorizeDinasScope($laporan);

        $validated = $request->validate([
            'status'            => 'required|in:' . implode(',', Laporan::STATUSES),
            'tindak_lanjut'     => 'required_if:status,' . Laporan::STATUS_DITOLAK . '|nullable|string|max:1000',
            'foto_penyelesaian' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ], [
            'tindak_lanjut.required_if' => 'Alasan penolakan wajib diisi jika status laporan ditolak.',
            'foto_penyelesaian.image'   => 'File bukti penyelesaian harus berupa gambar.',
            'foto_penyelesaian.max'     => 'Ukuran foto bukti penyelesaian maksimal 5MB.',
        ]);

        $statusLama = $laporan->status;
        $status = $validated['status'];
        $tindakLanjut = $validated['tindak_lanjut'] ?? null;
        $tanggalSelesai = $status === Laporan::STATUS_SELESAI
            ? (($laporan->isSelesai() ? $laporan->tanggal_selesai : null) ?? now())
            : null;

        $fotoPenyelesaian = $laporan->foto_penyelesaian;
        if ($request->hasFile('foto_penyelesaian')) {
            if ($laporan->foto_penyelesaian) {
                Storage::disk(Laporan::FOTO_DISK)->delete($laporan->foto_penyelesaian);
            }
            $fotoPenyelesaian = $request->file('foto_penyelesaian')->store(Laporan::FOTO_PENYELESAIAN_DIR, Laporan::FOTO_DISK);
        }

        $laporan->update([
            'status'            => $status,
            'tindak_lanjut'     => $tindakLanjut,
            'tanggal_selesai'   => $tanggalSelesai,
            'foto_penyelesaian' => $fotoPenyelesaian,
        ]);

        $isDitolak = $status === Laporan::STATUS_DITOLAK;
        $this->syncVerifikasi(
            $laporan,
            $isDitolak ? Laporan::STATUS_DITOLAK : Laporan::STATUS_DIVERIFIKASI,
            $isDitolak ? $tindakLanjut : null
        );

        $this->recordStatusLog($laporan, $statusLama, $status, $tindakLanjut);

        $statusLabels = [
            Laporan::STATUS_DIVERIFIKASI => 'Terverifikasi',
            Laporan::STATUS_DIPROSES     => 'Sedang Diproses / Ditindaklanjuti',
            Laporan::STATUS_SELESAI      => 'Selesai Ditangani',
            Laporan::STATUS_DITOLAK      => 'Ditolak',
            Laporan::STATUS_PENDING      => 'Menunggu Verifikasi',
        ];
        $statusLabel = $statusLabels[$status] ?? $status;

        $this->notifyReporter(
            $laporan,
            'Status Laporan: ' . $statusLabel,
            $this->formatLaporanLabel($laporan, 'Laporan #') . ' statusnya kini ' . $statusLabel . ($tindakLanjut ? '. Catatan: ' . $tindakLanjut : '')
        );

        return $this->redirectAfterUpdate($request, 'Status dan tindak lanjut laporan #' . $laporan->id . ' berhasil diperbarui!');
    }

    public function approveDelete(Laporan $laporan): RedirectResponse
    {
        $this->authorizeDinasScope($laporan);

        if (! $laporan->isMenungguHapus()) {
            return back()->with('error', self::MSG_TIDAK_MENGHAPUS);
        }

        $this->deleteLaporanFiles($laporan);
        $laporan->delete();

        return redirect()->route(self::ROUTE_PERMOHONAN_HAPUS)
            ->with('success', 'Laporan berhasil dihapus sesuai permohonan warga.');
    }

    public function rejectDelete(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorizeDinasScope($laporan);

        if (! $laporan->isMenungguHapus()) {
            return back()->with('error', self::MSG_TIDAK_MENGHAPUS);
        }

        $request->validate([
            'alasan_penolakan_hapus' => 'required|string|max:1000',
        ], [
            'alasan_penolakan_hapus.required' => 'Alasan penolakan permohonan hapus wajib diisi.',
        ]);

        $laporan->update([
            'status_penghapusan'      => 'ditolak_hapus',
            'alasan_penolakan_hapus'  => $request->alasan_penolakan_hapus,
            'tanggal_pengajuan_hapus' => null,
        ]);

        return redirect()->route(self::ROUTE_PERMOHONAN_HAPUS)
            ->with('success', 'Permohonan hapus laporan telah ditolak. Laporan tetap aktif.');
    }
}
