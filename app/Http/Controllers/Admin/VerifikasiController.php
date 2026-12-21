<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Notifikasi;
use App\Models\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class VerifikasiController extends Controller
{
    /**
     * Guard: Dinas hanya boleh memproses laporan yang sesuai instansinya.
     * Admin tidak terkena pembatasan ini.
     */
    private function authorizeForDinas(Laporan $laporan): void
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

    /**
     * Kirim notifikasi perubahan status ke pelapor jika laporan memiliki user_id terdaftar.
     */
    private function notifyReporter(Laporan $laporan, string $judul, string $detailPesan): void
    {
        if (! $laporan->user_id) {
            return;
        }

        $labelLaporan = $laporan->judul ?? 'Masalah #' . $laporan->id;

        Notifikasi::create([
            'user_id' => $laporan->user_id,
            'laporan_id' => $laporan->id,
            'judul' => $judul,
            'pesan' => 'Laporan "' . $labelLaporan . '" ' . $detailPesan,
        ]);
    }

    public function approve(Request $request, Laporan $laporan)
    {
        $this->authorizeForDinas($laporan);

        if ($laporan->status !== 'pending') {
            return back()->with('error', 'Laporan ini sudah diproses.');
        }

        $statusLama = $laporan->status;
        $tindakLanjut = $request->tindak_lanjut ?? 'Laporan telah diverifikasi oleh administrator dan diteruskan ke dinas terkait.';

        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status'             => 'diverifikasi',
                'alasan_penolakan'   => null,
                'tanggal_verifikasi' => now(),
            ]
        );

        $laporan->update([
            'status'          => 'diverifikasi',
            'tindak_lanjut'   => $tindakLanjut,
            'tanggal_selesai' => null,
        ]);

        $this->recordStatusLog($laporan, $statusLama, 'diverifikasi', $tindakLanjut);

        // Kirim notifikasi ke warga (FR-29) — hanya jika laporan memiliki user_id terdaftar
        $this->notifyReporter($laporan, 'Laporan Berhasil Diverifikasi', 'telah disetujui dan dipublikasikan.');

        return redirect()->route('admin.antrian')
            ->with('success', 'Laporan berhasil diverifikasi dan dipublikasikan.');
    }

    public function reject(Request $request, Laporan $laporan)
    {
        $this->authorizeForDinas($laporan);

        $validated = $request->validate([
            'tindak_lanjut' => 'required|string|min:5|max:1000',
        ], [
            'tindak_lanjut.required' => 'Alasan penolakan wajib diisi saat menolak laporan.',
            'tindak_lanjut.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        if ($laporan->status !== 'pending') {
            return back()->with('error', 'Laporan ini sudah diproses.');
        }

        $statusLama = $laporan->status;

        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status'             => 'ditolak',
                'alasan_penolakan'   => $validated['tindak_lanjut'],
                'tanggal_verifikasi' => now(),
            ]
        );

        $laporan->update([
            'status'          => 'ditolak',
            'tindak_lanjut'   => $validated['tindak_lanjut'],
            'tanggal_selesai' => null,
        ]);

        $this->recordStatusLog($laporan, $statusLama, 'ditolak', $validated['tindak_lanjut']);

        // Kirim notifikasi ke warga (FR-29) — hanya jika laporan memiliki user_id terdaftar
        $this->notifyReporter($laporan, 'Laporan Ditolak', 'ditolak dengan alasan: ' . $validated['tindak_lanjut']);

        return redirect()->route('admin.antrian')
            ->with('success', 'Laporan telah ditolak.');
    }

    /**
     * Memperbarui status penanganan dan mencatat tindak lanjut laporan (FR-14, FR-15)
     */
    public function updateStatus(Request $request, Laporan $laporan)
    {
        $this->authorizeForDinas($laporan);

        $validated = $request->validate([
            'status'            => 'required|in:pending,diverifikasi,diproses,selesai,ditolak',
            'tindak_lanjut'     => 'required_if:status,ditolak|nullable|string|max:1000',
            'foto_penyelesaian' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ], [
            'tindak_lanjut.required_if' => 'Alasan penolakan wajib diisi jika status laporan ditolak.',
            'foto_penyelesaian.image'   => 'File bukti penyelesaian harus berupa gambar.',
            'foto_penyelesaian.max'     => 'Ukuran foto bukti penyelesaian maksimal 5MB.',
        ]);

        $statusLama = $laporan->status;
        $status = $validated['status'];
        $tindakLanjut = $validated['tindak_lanjut'] ?? null;
        $tanggalSelesai = $status === 'selesai'
            ? (($laporan->isSelesai() ? $laporan->tanggal_selesai : null) ?? now())
            : null;

        $fotoPenyelesaian = $laporan->foto_penyelesaian;
        if ($request->hasFile('foto_penyelesaian')) {
            if ($laporan->foto_penyelesaian) {
                Storage::disk('public')->delete($laporan->foto_penyelesaian);
            }
            $fotoPenyelesaian = $request->file('foto_penyelesaian')->store('fotos-penyelesaian', 'public');
        }

        $laporan->update([
            'status'            => $status,
            'tindak_lanjut'     => $tindakLanjut,
            'tanggal_selesai'   => $tanggalSelesai,
            'foto_penyelesaian' => $fotoPenyelesaian,
        ]);

        // Buat atau perbarui catatan verifikasi
        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status'             => $status === 'ditolak' ? 'ditolak' : 'diverifikasi',
                'alasan_penolakan'   => $status === 'ditolak' ? $tindakLanjut : null,
                'tanggal_verifikasi' => now(),
            ]
        );

        $this->recordStatusLog($laporan, $statusLama, $status, $tindakLanjut);

        // Notifikasi ke warga (FR-29) — hanya jika laporan memiliki user_id terdaftar
        $statusLabels = [
            'diverifikasi' => 'Terverifikasi',
            'diproses'     => 'Sedang Diproses / Ditindaklanjuti',
            'selesai'      => 'Selesai Ditangani',
            'ditolak'      => 'Ditolak',
            'pending'      => 'Menunggu Verifikasi',
        ];

        $statusLabel = $statusLabels[$status] ?? $status;

        $this->notifyReporter(
            $laporan,
            'Status Laporan: ' . $statusLabel,
            'statusnya kini ' . $statusLabel . ($tindakLanjut ? '. Catatan: ' . $tindakLanjut : '')
        );

        if ($request->filled('redirect_to')) {
            return redirect($request->redirect_to)->with('success', 'Status dan tindak lanjut laporan #' . $laporan->id . ' berhasil diperbarui!');
        }

        return redirect()->route('admin.antrian')->with('success', 'Status dan tindak lanjut laporan #' . $laporan->id . ' berhasil diperbarui!');
    }

    public function approveDelete(Laporan $laporan)
    {
        $this->authorizeForDinas($laporan);

        if (! $laporan->isMenungguHapus()) {
            return back()->with('error', 'Laporan ini tidak sedang dalam permohonan penghapusan.');
        }

        if ($laporan->foto) {
            Storage::disk('public')->delete($laporan->foto);
        }
        if ($laporan->foto_penyelesaian) {
            Storage::disk('public')->delete($laporan->foto_penyelesaian);
        }

        $laporan->delete();

        return redirect()->route('admin.permohonan-hapus')
            ->with('success', 'Laporan berhasil dihapus sesuai permohonan warga.');
    }

    public function rejectDelete(Request $request, Laporan $laporan)
    {
        $this->authorizeForDinas($laporan);

        if (! $laporan->isMenungguHapus()) {
            return back()->with('error', 'Laporan ini tidak sedang dalam permohonan penghapusan.');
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

        return redirect()->route('admin.permohonan-hapus')
            ->with('success', 'Permohonan hapus laporan telah ditolak. Laporan tetap aktif.');
    }
}
