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
        $scopeDinas = fn($q) => $q->untukInstansi($user);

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
        $katQuery = Laporan::with('kategori')->untukInstansi($user);
        $perKategori = $katQuery->selectRaw('kategori_id, count(*) as total')
            ->groupBy('kategori_id')
            ->get()
            ->map(fn($l) => [
                'label' => $l->kategori->nama_kategori ?? 'Lainnya',
                'total' => $l->total,
                // Warna dipakai di atribut style, jadi hanya kode heksadesimal yang diteruskan
                'warna' => preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $l->kategori?->warna)
                    ? $l->kategori->warna
                    : '#6C3DE6',
            ])
            ->sortByDesc('total')
            ->values();

        // Chart data: laporan per bulan (6 bulan terakhir, bulan tanpa laporan tetap tampil bernilai 0)
        $awalBulan = now()->startOfMonth()->subMonths(5);
        $jumlahPerBulan = Laporan::where('created_at', '>=', $awalBulan)
            ->untukInstansi($user)
            ->get(['created_at'])
            ->countBy(fn($l) => $l->created_at?->format('Y-m') ?? now()->format('Y-m'));

        $perBulan = collect(range(0, 5))->map(function ($i) use ($awalBulan, $jumlahPerBulan) {
            $bulan = $awalBulan->copy()->addMonths($i)->format('Y-m');

            return (object) [
                'bulan' => $bulan,
                'total' => (int) ($jumlahPerBulan[$bulan] ?? 0),
            ];
        });

        $lapQuery = Laporan::with(['user', 'kategori'])->latest()->untukInstansi($user);
        $laporanTerbaru = $lapQuery->take(10)->get();

        return view('admin.dashboard', compact('stats', 'perKategori', 'perBulan', 'laporanTerbaru'));
    }

    /**
     * Mengelola seluruh laporan yang masuk (FR-12, FR-17, FR-18)
     */
    public function kelolaLaporan(Request $request)
    {
        $user = Auth::user();
        $scopeDinas = fn($q) => $q->untukInstansi($user);

        $metrik = [
            'total'        => $scopeDinas(Laporan::query())->count(),
            'pending'      => $scopeDinas(Laporan::where('status', Laporan::STATUS_PENDING))->count(),
            'diverifikasi' => $scopeDinas(Laporan::where('status', Laporan::STATUS_DIVERIFIKASI))->count(),
            'diproses'     => $scopeDinas(Laporan::where('status', Laporan::STATUS_DIPROSES))->count(),
            'selesai'      => $scopeDinas(Laporan::where('status', Laporan::STATUS_SELESAI))->count(),
        ];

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
