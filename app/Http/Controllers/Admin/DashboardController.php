<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Transportasi;
use App\Models\User;
use App\Models\Verifikasi;
use App\Models\Wilayah;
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
        $user = Auth::user();
        $isDinas = $this->isDinasScoped($user);
        $scopeDinas = fn($q) => $isDinas ? $q->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi)) : $q;

        $stats = [
            'total_laporan' => $scopeDinas(Laporan::query())->count(),
            'pending' => $scopeDinas(Laporan::where('status', Laporan::STATUS_PENDING))->count(),
            'diverifikasi' => $scopeDinas(Laporan::where('status', Laporan::STATUS_DIVERIFIKASI))->count(),
            'diproses' => $scopeDinas(Laporan::where('status', Laporan::STATUS_DIPROSES))->count(),
            'selesai' => $scopeDinas(Laporan::where('status', Laporan::STATUS_SELESAI))->count(),
            'ditolak' => $scopeDinas(Laporan::where('status', Laporan::STATUS_DITOLAK))->count(),
            'total_transportasi' => Transportasi::where('is_active', true)->count(),
            'total_wilayah' => Wilayah::count(),
            'total_warga' => User::where('role', 'warga')->count(),
            'total_admin' => User::whereIn('role', ['admin', 'dinas'])->count(),
        ];

        // Chart data: laporan per kategori
        $katQuery = Laporan::with('kategori');
        if ($isDinas) {
            $katQuery->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi));
        }
        $perKategori = $katQuery->selectRaw('kategori_id, count(*) as total')
            ->groupBy('kategori_id')
            ->get()
            ->map(fn($l) => [
                'label' => $l->kategori->nama_kategori ?? 'Lainnya',
                'total' => $l->total,
                'warna' => $l->kategori->warna ?? '#6C3DE6',
            ]);

        // Chart data: laporan per bulan (6 bulan terakhir, kompatibel SQLite & MySQL)
        $bulanQuery = Laporan::where('created_at', '>=', now()->subMonths(6));
        if ($isDinas) {
            $bulanQuery->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi));
        }
        $perBulan = $bulanQuery->get(['created_at'])
            ->groupBy(fn($l) => $l->created_at?->format('Y-m') ?? now()->format('Y-m'))
            ->map(fn($group, $bulan) => (object) [
                'bulan' => $bulan,
                'total' => $group->count(),
            ])
            ->sortKeys()
            ->values();

        $lapQuery = Laporan::with(['user', 'kategori'])->latest();
        if ($isDinas) {
            $lapQuery->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi));
        }
        $laporanTerbaru = $lapQuery->take(10)->get();

        return view('admin.dashboard', compact('stats', 'perKategori', 'perBulan', 'laporanTerbaru'));
    }

    /**
     * Mengelola seluruh laporan yang masuk (FR-12, FR-17, FR-18)
     */
    public function kelolaLaporan(Request $request)
    {
        $user = Auth::user();
        $isDinas = $this->isDinasScoped($user);
        $scopeDinas = fn($q) => $isDinas ? $q->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi)) : $q;

        $metrik = [
            'total'        => $scopeDinas(Laporan::query())->count(),
            'pending'      => $scopeDinas(Laporan::where('status', Laporan::STATUS_PENDING))->count(),
            'diverifikasi' => $scopeDinas(Laporan::where('status', Laporan::STATUS_DIVERIFIKASI))->count(),
            'diproses'     => $scopeDinas(Laporan::where('status', Laporan::STATUS_DIPROSES))->count(),
            'selesai'      => $scopeDinas(Laporan::where('status', Laporan::STATUS_SELESAI))->count(),
        ];

        $query = Laporan::with(['user', 'kategori']);

        if ($isDinas) {
            $query->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi));
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%")
                    ->orWhere('wilayah', 'like', "%{$q}%")
                    ->orWhere('kode_tiket', 'like', "%{$q}%")
                    ->orWhere('nama_pelapor', 'like', "%{$q}%");
            });
        }

        if ($request->filled('tipe_pelapor')) {
            if ($request->tipe_pelapor === 'tamu') {
                $query->whereNull('user_id');
            } elseif ($request->tipe_pelapor === 'warga') {
                $query->whereNotNull('user_id');
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('wilayah')) {
            $query->where('wilayah', $request->wilayah);
        }

        $laporans = $query->latest()->paginate(15)->withQueryString();
        $kategoris = Kategori::all();
        $wilayahs = Wilayah::orderBy('nama')->get();

        return view('admin.laporan.index', compact('laporans', 'kategoris', 'wilayahs', 'metrik'));
    }

    public function antrian()
    {
        $user = Auth::user();
        $query = Laporan::with(['user', 'kategori'])->where('status', Laporan::STATUS_PENDING);
        if ($this->isDinasScoped($user)) {
            $query->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi));
        }
        $laporans = $query->latest()->paginate(15);

        return view('admin.verifikasi.antrian', compact('laporans'));
    }

    public function riwayat()
    {
        $laporans = Laporan::with(['user', 'kategori', 'verifikasi'])
            ->whereHas('verifikasi', fn($q) => $q->where(Verifikasi::administratorColumn(), Auth::id()))
            ->latest()
            ->paginate(15);

        return view('admin.verifikasi.riwayat', compact('laporans'));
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
        $query = Laporan::with(['user', 'kategori'])
            ->where('status_penghapusan', 'menunggu_verifikasi');

        // Dinas hanya melihat permohonan hapus laporan sesuai instansinya
        if ($user && $user->isDinas() && $user->instansi) {
            $query->whereHas('kategori', fn($k) => $k->where('dinas_terkait', $user->instansi));
        }

        $laporans = $query->latest('tanggal_pengajuan_hapus')->paginate(15);

        return view('admin.verifikasi.permohonan-hapus', compact('laporans'));
    }
}
