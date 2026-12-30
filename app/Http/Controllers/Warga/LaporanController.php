<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Services\LaporanFotoService;
use App\Services\LaporanSubmissionService;
use App\Services\LaporanWilayahService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class LaporanController extends Controller
{
    use AuthorizesRequests;

    private const ROUTE_INDEX = 'warga.laporan.index';
    private const RULE_NUMERIC = 'required|numeric';

    public function __construct(
        private readonly LaporanSubmissionService $submissionService,
        private readonly LaporanFotoService $fotoService,
        private readonly LaporanWilayahService $wilayahService,
    ) {
    }

    private function standardLaporanRules(): array
    {
        return [
            'judul'             => 'required|string|min:5|max:255',
            'kategori_id'       => 'required|exists:kategoris,id',
            'latitude'          => self::RULE_NUMERIC,
            'longitude'         => self::RULE_NUMERIC,
            'wilayah'           => 'required|string',
            'alamat_detail'     => 'nullable|string|max:255',
            'deskripsi'         => 'required|string|min:15|max:2000',
            'foto'              => Laporan::fotoValidationRule(),
            'tingkat_keparahan' => 'required|in:rendah,sedang,tinggi',
        ];
    }

    public function index(Request $request)
    {
        $base = Laporan::where('user_id', Auth::id());
        $stats = [
            'total'   => (clone $base)->count(),
            'pending' => (clone $base)->where('status', Laporan::STATUS_PENDING)->count(),
            'proses'  => (clone $base)->whereIn('status', [Laporan::STATUS_DIVERIFIKASI, Laporan::STATUS_DIPROSES])->count(),
            'selesai' => (clone $base)->where('status', Laporan::STATUS_SELESAI)->count(),
        ];

        $query = Laporan::with('kategori')
            ->where('user_id', Auth::id());

        if ($request->filled('status') && in_array($request->status, Laporan::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        $laporans = $query->latest()->paginate(10)->withQueryString();

        return view(self::ROUTE_INDEX, compact('laporans', 'stats'));
    }

    public function cepat(Request $request)
    {
        $kategoris = Kategori::all();
        $kecamatan = $this->wilayahService->daftarWilayah();
        $initLat   = $request->query('lat', -7.02);
        $initLng   = $request->query('lng', 107.60);
        return view('warga.laporan.cepat', compact('kategoris', 'kecamatan', 'initLat', 'initLng'));
    }

    public function storeCepat(Request $request)
    {
        $validated = $request->validate([
            'kategori_id'       => 'required|exists:kategoris,id',
            'latitude'          => self::RULE_NUMERIC,
            'longitude'         => self::RULE_NUMERIC,
            'wilayah'           => 'nullable|string',
            'alamat_detail'     => 'nullable|string|max:255',
            'deskripsi'         => 'required|string|min:5|max:1000',
            'foto'              => Laporan::fotoValidationRule(),
            'tingkat_keparahan' => 'nullable|in:rendah,sedang,tinggi',
        ], [
            'kategori_id.required' => 'Silakan pilih salah satu kategori permasalahan.',
            'deskripsi.required'   => 'Keterangan singkat kejadian wajib diisi.',
            'latitude.required'    => 'Titik lokasi belum ditentukan.',
            'longitude.required'   => 'Titik lokasi belum ditentukan.',
        ] + Laporan::fotoValidationMessages());
        $this->wilayahService->ensurePoint(
            $validated['wilayah'] ?? null,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            true
        );

        $kategori = Kategori::findOrFail($validated['kategori_id']);
        $wilayah = $validated['wilayah'] ?? 'Kabupaten Bandung';
        $judul = $request->filled('judul') ? $request->judul : ($kategori->nama_kategori . ' di ' . $wilayah);

        $this->submissionService->create([
            'user_id'           => Auth::id(),
            'kategori_id'       => $kategori->id,
            'judul'             => $judul,
            'latitude'          => $validated['latitude'],
            'longitude'         => $validated['longitude'],
            'wilayah'           => $wilayah,
            'alamat_detail'     => $validated['alamat_detail'] ?? null,
            'deskripsi'         => $validated['deskripsi'],
            'tingkat_keparahan' => $validated['tingkat_keparahan'] ?? 'sedang',
        ], $request->file('foto'));

        return redirect()->route(self::ROUTE_INDEX)
            ->with('success', '⚡ Laporan Cepat Anda berhasil dikirim dan otomatis masuk dalam antrean verifikasi!');
    }

    public function create(Request $request)
    {
        $kategoris = Kategori::all();
        $kecamatan = $this->wilayahService->daftarWilayah();
        $initLat   = $request->query('lat');
        $initLng   = $request->query('lng');
        return view('warga.laporan.create', compact('kategoris', 'kecamatan', 'initLat', 'initLng'));
    }

    /**
     * Memastikan kecamatan yang dipilih sesuai dengan titik pada peta.
     *
     * Reverse geocoding dipakai untuk mendapatkan kecamatan dari koordinat,
     * kemudian hasilnya dibandingkan dengan pilihan warga.
     */
    public function cekWilayah(Request $request)
    {
        $validated = $request->validate([
            'wilayah' => 'required|string|max:100',
            'lat'     => 'required|numeric|between:-90,90',
            'lng'     => 'required|numeric|between:-180,180',
        ]);

        $result = $this->wilayahService->checkSelectedWilayah(
            trim($validated['wilayah']),
            (float) $validated['lat'],
            (float) $validated['lng']
        );

        return response()->json($result['payload'], $result['http_status']);
    }

    public function store(Request $request)
    {
        $rules = $this->standardLaporanRules();
        $rules['foto'] = Laporan::requiredFotoValidationRule();

        $validated = $request->validate($rules, [
            'judul.required'       => 'Judul laporan wajib diisi.',
            'kategori_id.required' => 'Kategori permasalahan wajib dipilih.',
            'deskripsi.required'   => 'Deskripsi kejadian wajib diisi minimal 15 karakter.',
            'foto.required'        => 'Foto bukti wajib diunggah.',
        ] + Laporan::fotoValidationMessages());
        $this->wilayahService->ensurePoint(
            $validated['wilayah'],
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        $laporan = $this->submissionService->create([
            'user_id'           => Auth::id(),
            'kategori_id'       => $validated['kategori_id'],
            'judul'             => $validated['judul'],
            'latitude'          => $validated['latitude'],
            'longitude'         => $validated['longitude'],
            'wilayah'           => $validated['wilayah'],
            'alamat_detail'     => $validated['alamat_detail'] ?? null,
            'deskripsi'         => $validated['deskripsi'],
            'tingkat_keparahan' => $validated['tingkat_keparahan'],
        ], $request->file('foto'));

        return redirect()->route(self::ROUTE_INDEX)
            ->with('success', 'Laporan berhasil dikirim dan kini masuk dalam antrean verifikasi.');
    }

    public function show(Laporan $laporan)
    {
        Gate::authorize('view', $laporan);
        $laporan->load(['kategori', 'komentars.user', 'verifikasi.administrator', 'statusLogs.changedByUser']);
        return view('warga.laporan.show', compact('laporan'));
    }

    public function edit(Laporan $laporan)
    {
        Gate::authorize('update', $laporan);
        $kategoris = Kategori::all();
        $kecamatan = $this->wilayahService->daftarWilayah();
        return view('warga.laporan.edit', compact('laporan', 'kategoris', 'kecamatan'));
    }

    public function update(Request $request, Laporan $laporan)
    {
        Gate::authorize('update', $laporan);

        $validated = $request->validate(
            $this->standardLaporanRules(),
            Laporan::fotoValidationMessages()
        );
        $this->wilayahService->ensurePoint(
            $validated['wilayah'],
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        $laporan->update([
            'judul'             => $validated['judul'],
            'kategori_id'       => $validated['kategori_id'],
            'latitude'          => $validated['latitude'],
            'longitude'         => $validated['longitude'],
            'wilayah'           => $validated['wilayah'],
            'alamat_detail'     => $validated['alamat_detail'] ?? null,
            'deskripsi'         => $validated['deskripsi'],
            'foto'              => $this->fotoService->upload($request->file('foto'), $laporan->foto),
            'tingkat_keparahan' => $validated['tingkat_keparahan'],
        ]);

        return redirect()->route('warga.laporan.show', $laporan)
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    public function destroy(Laporan $laporan)
    {
        Gate::authorize('delete', $laporan);

        $this->fotoService->deleteLaporanFiles($laporan);

        $laporan->delete();

        return redirect()->route(self::ROUTE_INDEX)
            ->with('success', 'Laporan berhasil dihapus.');
    }

    public function ajukanHapus(Request $request, Laporan $laporan)
    {
        if ($laporan->user_id !== Auth::id()) {
            abort(403);
        }

        if ($laporan->isMenungguHapus()) {
            return back()->with('error', 'Permohonan hapus laporan ini sudah diajukan dan sedang menunggu verifikasi admin.');
        }

        $request->validate([
            'alasan_penghapusan' => 'required|string|min:10|max:500',
        ]);

        $laporan->update([
            'status_penghapusan'      => 'menunggu_verifikasi',
            'alasan_penghapusan'      => $request->alasan_penghapusan,
            'tanggal_pengajuan_hapus' => now(),
        ]);

        return back()->with('success', 'Permohonan penghapusan laporan telah dikirim. Menunggu verifikasi admin.');
    }

    public function batalHapus(Laporan $laporan)
    {
        if ($laporan->user_id !== Auth::id()) {
            abort(403);
        }

        $laporan->update([
            'status_penghapusan'      => null,
            'alasan_penghapusan'      => null,
            'tanggal_pengajuan_hapus' => null,
        ]);

        return back()->with('success', 'Permohonan hapus berhasil dibatalkan.');
    }
}
