<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerifikasiController extends Controller
{
    /**
     * Guard: Dinas hanya boleh memproses laporan yang sesuai instansinya.
     * Admin tidak terkena pembatasan ini.
     */
    private function authorizeForDinas(Laporan $laporan): void
    {
        $user = auth()->user();

        if ($user->isDinas()) {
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

    public function approve(Request $request, Laporan $laporan)
    {
        $this->authorizeForDinas($laporan);

        if ($laporan->status !== 'pending') {
            return back()->with('error', 'Laporan ini sudah diproses.');
        }

        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status' => 'diverifikasi',
                'alasan_penolakan' => null,
                'tanggal_verifikasi' => now(),
            ]
        );

        $laporan->update([
            'status' => 'diverifikasi',
            'tindak_lanjut' => $request->tindak_lanjut ?? 'Laporan telah diverifikasi oleh administrator dan diteruskan ke dinas terkait.',
        ]);

        // Kirim notifikasi ke warga (FR-29) — hanya jika laporan memiliki user_id terdaftar
        if ($laporan->user_id) {
            Notifikasi::create([
                'user_id' => $laporan->user_id,
                'laporan_id' => $laporan->id,
                'judul' => 'Laporan Berhasil Diverifikasi',
                'pesan' => 'Laporan "' . ($laporan->judul ?? 'Masalah #' . $laporan->id) . '" telah disetujui dan dipublikasikan.',
            ]);
        }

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
        ]);

        if ($laporan->status !== 'pending') {
            return back()->with('error', 'Laporan ini sudah diproses.');
        }

        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status' => 'ditolak',
                'alasan_penolakan' => $validated['tindak_lanjut'],
                'tanggal_verifikasi' => now(),
            ]
        );

        $laporan->update([
            'status' => 'ditolak',
            'tindak_lanjut' => $validated['tindak_lanjut'],
        ]);

        // Kirim notifikasi ke warga (FR-29) — hanya jika laporan memiliki user_id terdaftar
        if ($laporan->user_id) {
            Notifikasi::create([
                'user_id' => $laporan->user_id,
                'laporan_id' => $laporan->id,
                'judul' => 'Laporan Ditolak',
                'pesan' => 'Laporan "' . ($laporan->judul ?? 'Masalah #' . $laporan->id) . '" ditolak dengan alasan: ' . $validated['tindak_lanjut'],
            ]);
        }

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
            'status' => 'required|in:pending,diverifikasi,diproses,selesai,ditolak',
            'tindak_lanjut' => 'required_if:status,ditolak|nullable|string|max:1000',
        ], [
            'tindak_lanjut.required_if' => 'Alasan penolakan wajib diisi jika status laporan ditolak.',
        ]);

        $status = $validated['status'];
        $tindakLanjut = $validated['tindak_lanjut'] ?? null;
        $tanggalSelesai = null;

        if ($status === 'selesai') {
            $tanggalSelesai = ($laporan->isSelesai() ? $laporan->tanggal_selesai : null) ?? now();
        }

        $laporan->update([
            'status' => $status,
            'tindak_lanjut' => $tindakLanjut,
            'tanggal_selesai' => $tanggalSelesai,
        ]);

        // Buat atau perbarui catatan verifikasi
        Verifikasi::updateOrCreate(
            ['laporan_id' => $laporan->id],
            [
                Verifikasi::administratorColumn() => Auth::id(),
                'status' => $validated['status'] === 'ditolak' ? 'ditolak' : 'diverifikasi',
                'alasan_penolakan' => $validated['status'] === 'ditolak' ? ($validated['tindak_lanjut'] ?? null) : null,
                'tanggal_verifikasi' => now(),
            ]
        );

        // Notifikasi ke warga (FR-29) — hanya jika laporan memiliki user_id terdaftar
        if ($laporan->user_id) {
            $statusLabels = [
                'diverifikasi' => 'Terverifikasi',
                'diproses' => 'Sedang Diproses / Ditindaklanjuti',
                'selesai' => 'Selesai Ditangani',
                'ditolak' => 'Ditolak',
                'pending' => 'Menunggu Verifikasi',
            ];

            $catatan = $validated['tindak_lanjut'] ?? null;

            Notifikasi::create([
                'user_id' => $laporan->user_id,
                'laporan_id' => $laporan->id,
                'judul' => 'Status Laporan: ' . ($statusLabels[$validated['status']] ?? $validated['status']),
                'pesan' => 'Laporan "' . ($laporan->judul ?? 'Laporan #' . $laporan->id) . '" statusnya kini ' . ($statusLabels[$validated['status']] ?? $validated['status']) . ($catatan ? '. Catatan: ' . $catatan : ''),
            ]);
        }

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

        // Hapus foto jika ada
        if ($laporan->foto) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($laporan->foto);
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
