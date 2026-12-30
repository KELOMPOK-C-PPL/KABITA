<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Services\LaporanFotoService;
use App\Services\LaporanStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerifikasiController extends Controller
{
    private const ROUTE_ANTRIAN = 'admin.antrian';
    private const ROUTE_PERMOHONAN_HAPUS = 'admin.permohonan-hapus';
    private const MSG_SUDAH_DIPROSES = 'Laporan ini sudah diproses.';
    private const MSG_TIDAK_MENGHAPUS = 'Laporan ini tidak sedang dalam permohonan penghapusan.';

    public function __construct(
        private readonly LaporanFotoService $fotoService,
        private readonly LaporanStatusService $statusService,
    ) {
    }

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

    public function approve(Request $request, Laporan $laporan): RedirectResponse
    {
        $this->authorizeDinasScope($laporan);

        if (! $laporan->isPending()) {
            return back()->with('error', self::MSG_SUDAH_DIPROSES);
        }

        $tindakLanjut = $request->tindak_lanjut ?? 'Laporan telah diverifikasi oleh administrator dan diteruskan ke dinas terkait.';
        $this->statusService->approve($laporan, $tindakLanjut);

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

        $alasan = $validated['tindak_lanjut'];
        $this->statusService->reject($laporan, $alasan);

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

        $status = $validated['status'];
        $tindakLanjut = $validated['tindak_lanjut'] ?? null;
        $this->statusService->update($laporan, $status, $tindakLanjut, $request->file('foto_penyelesaian'));

        $pesanSukses = 'Status dan tindak lanjut laporan #' . $laporan->id . ' berhasil diperbarui!';
        if ($request->filled('redirect_to')) {
            return redirect($request->redirect_to)->with('success', $pesanSukses);
        }

        return redirect()->route(self::ROUTE_ANTRIAN)->with('success', $pesanSukses);
    }

    public function approveDelete(Laporan $laporan): RedirectResponse
    {
        $this->authorizeDinasScope($laporan);

        if (! $laporan->isMenungguHapus()) {
            return back()->with('error', self::MSG_TIDAK_MENGHAPUS);
        }

        $this->fotoService->deleteLaporanFiles($laporan);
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
