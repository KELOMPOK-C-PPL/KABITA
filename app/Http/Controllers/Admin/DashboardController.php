<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Transportasi;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\FilterLaporan;
use App\Support\StatistikLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private function isDinasScoped(?\App\Models\User $user): bool
    {
        return (bool) ($user && $user->isDinas() && $user->instansi);
    }

    public function index()
    {
        $statistik = new StatistikLaporan(Auth::user());

        return view('admin.dashboard', [
            'stats' => $statistik->ringkasan() + $this->statistikSistem(),
            'perKategori' => $statistik->perKategori(),
            'perBulan' => $statistik->perBulan(),
            'laporanTerbaru' => $statistik->laporan()->with(['user', 'kategori'])->latest()->take(10)->get(),
        ]);
    }

    /** Angka yang berlaku untuk seluruh sistem, tidak dibatasi instansi. */
    private function statistikSistem(): array
    {
        return [
            'total_transportasi' => Transportasi::where('is_active', true)->count(),
            'total_wilayah' => Wilayah::count(),
            'total_warga' => User::where('role', 'warga')->count(),
            'total_admin' => User::whereIn('role', ['admin', 'dinas'])->count(),
        ];
    }

    /**
     * Mengelola seluruh laporan yang masuk (FR-12, FR-17, FR-18)
     */
    public function kelolaLaporan(Request $request)
    {
        $user = Auth::user();
        $ringkasan = (new StatistikLaporan($user))->ringkasan();
        $metrik = ['total' => $ringkasan['total_laporan']] + $ringkasan;

        $query = Laporan::with(['user', 'kategori'])->untukInstansi($user);

        FilterLaporan::terapkan($query, $request);

        $laporans = $query->latest()->paginate(15)->withQueryString();
        // Dinas hanya ditawari kategori yang memang menjadi tanggung jawab instansinya
        $kategoris = Kategori::when(
            $this->isDinasScoped($user),
            fn ($q) => $q->where('dinas_terkait', $user->instansi)
        )->get();
        $wilayahs = Wilayah::orderBy('nama')->get();

        return view('admin.laporan.index', compact('laporans', 'kategoris', 'wilayahs', 'metrik'));
    }

    public function antrian()
    {
        $user = Auth::user();
        $query = Laporan::with(['user', 'kategori'])
            ->where('status', Laporan::STATUS_PENDING)
            ->untukInstansi($user);
        $laporans = $query->latest()->paginate(15);

        return view('admin.verifikasi.antrian', compact('laporans'));
    }

    public function riwayat(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,diverifikasi,diproses,selesai,ditolak',
            'q' => 'nullable|string|max:100',
        ]);

        $statusLogs = LaporanStatusLog::with(['laporan.user', 'laporan.kategori', 'changedByUser'])
            ->where('changed_by', Auth::id())
            ->whereHas('laporan')
            ->when($this->isDinasScoped(Auth::user()), fn($query) => $query->whereHas(
                'laporan.kategori',
                fn($kategori) => $kategori->where('dinas_terkait', Auth::user()->instansi)
            ))
            ->when($validated['status'] ?? null, fn($query, $status) => $query->where('status_ke', $status))
            ->when($validated['q'] ?? null, function ($query, $keyword) {
                $query->whereHas('laporan', fn($laporan) => $laporan
                    ->where('judul', 'like', "%{$keyword}%")
                    ->orWhere('wilayah', 'like', "%{$keyword}%")
                    ->orWhere('kode_tiket', 'like', "%{$keyword}%"));
            })
            ->latest('created_at')
            ->paginate(15);
        $statusLogs->withQueryString();

        return view('admin.verifikasi.riwayat', compact('statusLogs'));
    }

    public function show(Laporan $laporan)
    {
        $user = Auth::user();
        $laporan->load(['user', 'kategori', 'komentars.user', 'verifikasi', 'statusLogs.changedByUser']);

        if ($this->isDinasScoped($user) && $laporan->kategori?->dinas_terkait !== $user->instansi) {
            abort(403, 'Anda tidak memiliki akses ke laporan di luar instansi Anda.');
        }

        return view('admin.verifikasi.show', compact('laporan'));
    }

    public function permohonanHapus()
    {
        $user = Auth::user();
        // Dinas hanya melihat permohonan hapus laporan sesuai instansinya
        $query = Laporan::with(['user', 'kategori'])
            ->where('status_penghapusan', 'menunggu_verifikasi')
            ->untukInstansi($user);

        $laporans = $query->latest('tanggal_pengajuan_hapus')->paginate(15);

        return view('admin.verifikasi.permohonan-hapus', compact('laporans'));
    }
}
