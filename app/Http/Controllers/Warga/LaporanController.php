<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Wilayah;
use App\Support\KabupatenBandung;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LaporanController extends Controller
{
    use AuthorizesRequests;

    private const ROUTE_INDEX = 'warga.laporan.index';
    private const RULE_NUMERIC = 'required|numeric';

    private function getDaftarWilayah(): array
    {
        return KabupatenBandung::kecamatan();
    }

    private function uploadFoto(Request $request, ?string $existingPath = null): ?string
    {
        if (! $request->hasFile('foto')) {
            return $existingPath;
        }

        if ($existingPath) {
            Storage::disk(Laporan::FOTO_DISK)->delete($existingPath);
        }

        return $request->file('foto')->store(Laporan::FOTO_DIR, Laporan::FOTO_DISK);
    }

    private function recordInitialStatusLog(Laporan $laporan): void
    {
        LaporanStatusLog::create([
            'laporan_id'  => $laporan->id,
            'changed_by'  => Auth::id(),
            'status_dari' => null,
            'status_ke'   => Laporan::STATUS_PENDING,
            'catatan'     => 'Laporan diterima sistem',
        ]);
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

    private function ensureKabupatenBandungPoint(Request $request, bool $wilayahOptional = false): void
    {
        $wilayah = trim((string) $request->input('wilayah', ''));
        $latitude = (float) $request->input('latitude');
        $longitude = (float) $request->input('longitude');
        $errors = [];

        if ((! $wilayahOptional || $wilayah !== '') && ! in_array($wilayah, KabupatenBandung::kecamatan(), true)) {
            $errors['wilayah'] = 'Wilayah harus merupakan kecamatan di Kabupaten Bandung.';
        }

        if (! KabupatenBandung::containsInServiceBounds($latitude, $longitude)) {
            $errors['latitude'] = 'Titik lokasi harus berada di dalam wilayah Kabupaten Bandung.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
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
        $kecamatan = $this->getDaftarWilayah();
        $initLat   = $request->query('lat', -7.02);
        $initLng   = $request->query('lng', 107.60);
        return view('warga.laporan.cepat', compact('kategoris', 'kecamatan', 'initLat', 'initLng'));
    }

    public function storeCepat(Request $request)
    {
        $request->validate([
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
        $this->ensureKabupatenBandungPoint($request, true);

        $kategori = Kategori::findOrFail($request->kategori_id);
        $wilayah = $request->wilayah ?: 'Kabupaten Bandung';
        $judul = $request->filled('judul') ? $request->judul : ($kategori->nama_kategori . ' di ' . $wilayah);

        $laporan = Laporan::create([
            'kode_tiket'        => Laporan::generateKodeTiket(),
            'user_id'           => Auth::id(),
            'kategori_id'       => $kategori->id,
            'judul'             => $judul,
            'latitude'          => $request->latitude,
            'longitude'         => $request->longitude,
            'wilayah'           => $wilayah,
            'alamat_detail'     => $request->alamat_detail,
            'deskripsi'         => $request->deskripsi,
            'foto'              => $this->uploadFoto($request),
            'tingkat_keparahan' => $request->tingkat_keparahan ?: 'sedang',
            'status'            => Laporan::STATUS_PENDING,
        ]);

        $this->recordInitialStatusLog($laporan);

        return redirect()->route(self::ROUTE_INDEX)
            ->with('success', '⚡ Laporan Cepat Anda berhasil dikirim dan otomatis masuk dalam antrean verifikasi!');
    }

    public function create(Request $request)
    {
        $kategoris = Kategori::all();
        $kecamatan = $this->getDaftarWilayah();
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

        $wilayah = trim($validated['wilayah']);
        $latitude = (float) $validated['lat'];
        $longitude = (float) $validated['lng'];

        if (! in_array($wilayah, $this->getDaftarWilayah(), true)) {
            return response()->json([
                'valid'   => false,
                'status'  => 'invalid',
                'message' => 'Kecamatan yang dipilih belum tersedia dalam data wilayah.',
            ], 422);
        }

        if (! KabupatenBandung::containsInServiceBounds($latitude, $longitude)) {
            return response()->json([
                'valid'   => false,
                'status'  => 'out_of_area',
                'message' => 'Titik peta berada di luar Kabupaten Bandung. Silakan pilih titik di dalam wilayah Kabupaten Bandung.',
            ]);
        }

        try {
            $cacheKey = sprintf(
                'kabita.reverse-wilayah.%s.%s',
                number_format($latitude, 5, '.', ''),
                number_format($longitude, 5, '.', '')
            );
            $address = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($latitude, $longitude) {
                $response = Http::withHeaders([
                    'User-Agent' => 'KABITA/1.0 (laporan warga)',
                ])
                    ->acceptJson()
                    ->timeout(5)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format'          => 'jsonv2',
                        'lat'             => $latitude,
                        'lon'             => $longitude,
                        'zoom'            => 18,
                        'addressdetails'  => 1,
                        'accept-language' => 'id',
                    ]);

                return $response->successful() ? $response->json('address', []) : null;
            });

            if (! is_array($address) || $address === []) {
                return response()->json([
                    'valid'   => false,
                    'status'  => 'unavailable',
                    'message' => 'Lokasi belum dapat diverifikasi. Silakan tunggu sebentar lalu pilih ulang titik peta.',
                ], 503);
            }

            $candidateFields = [
                'city_district', 'district', 'town', 'municipality',
                'county', 'village', 'suburb',
            ];
            $candidates = collect($candidateFields)
                ->map(fn (string $field) => $address[$field] ?? null)
                ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->values();
            $target = $this->normalizeWilayahName($wilayah);
            $matched = $candidates->first(fn (string $candidate) =>
                $this->normalizeWilayahName($candidate) === $target
            );

            if ($matched) {
                return response()->json([
                    'valid'            => true,
                    'status'           => 'valid',
                    'detected_wilayah' => $matched,
                    'message'          => "Titik peta sesuai dengan Kecamatan {$wilayah}.",
                ]);
            }

            $detectedWilayah = $candidates->first();
            $message = $detectedWilayah
                ? "Titik peta terdeteksi di {$detectedWilayah}, bukan Kecamatan {$wilayah}. Silakan sesuaikan pilihan wilayah atau pindahkan titik peta."
                : 'Kecamatan pada titik peta belum dapat dikenali. Silakan pindahkan titik peta dan coba lagi.';

            return response()->json([
                'valid'            => false,
                'status'           => 'mismatch',
                'detected_wilayah' => $detectedWilayah,
                'message'          => $message,
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'valid'   => false,
                'status'  => 'unavailable',
                'message' => 'Lokasi belum dapat diverifikasi karena layanan peta sedang tidak tersedia. Silakan coba lagi.',
            ], 503);
        }
    }

    private function normalizeWilayahName(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\b(kecamatan|kec\.?)\b/u', ' ', $value) ?? $value;
        $value = preg_replace('/[^\pL\pN]+/u', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    public function store(Request $request)
    {
        $rules = $this->standardLaporanRules();
        $rules['foto'] = 'required|image|mimes:jpeg,png,jpg,webp|max:5120';

        $request->validate($rules, [
            'judul.required'       => 'Judul laporan wajib diisi.',
            'kategori_id.required' => 'Kategori permasalahan wajib dipilih.',
            'deskripsi.required'   => 'Deskripsi kejadian wajib diisi minimal 15 karakter.',
            'foto.required'        => 'Foto bukti wajib diunggah.',
        ] + Laporan::fotoValidationMessages());
        $this->ensureKabupatenBandungPoint($request);

        $laporan = Laporan::create([
            'kode_tiket'        => Laporan::generateKodeTiket(),
            'user_id'           => Auth::id(),
            'kategori_id'       => $request->kategori_id,
            'judul'             => $request->judul,
            'latitude'          => $request->latitude,
            'longitude'         => $request->longitude,
            'wilayah'           => $request->wilayah,
            'alamat_detail'     => $request->alamat_detail,
            'deskripsi'         => $request->deskripsi,
            'foto'              => $this->uploadFoto($request),
            'tingkat_keparahan' => $request->tingkat_keparahan,
            'status'            => Laporan::STATUS_PENDING,
        ]);

        $this->recordInitialStatusLog($laporan);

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
        $kecamatan = $this->getDaftarWilayah();
        return view('warga.laporan.edit', compact('laporan', 'kategoris', 'kecamatan'));
    }

    public function update(Request $request, Laporan $laporan)
    {
        Gate::authorize('update', $laporan);

        $request->validate(
            $this->standardLaporanRules(),
            Laporan::fotoValidationMessages()
        );
        $this->ensureKabupatenBandungPoint($request);

        $laporan->update([
            'judul'             => $request->judul,
            'kategori_id'       => $request->kategori_id,
            'latitude'          => $request->latitude,
            'longitude'         => $request->longitude,
            'wilayah'           => $request->wilayah,
            'alamat_detail'     => $request->alamat_detail,
            'deskripsi'         => $request->deskripsi,
            'foto'              => $this->uploadFoto($request, $laporan->foto),
            'tingkat_keparahan' => $request->tingkat_keparahan,
        ]);

        return redirect()->route('warga.laporan.show', $laporan)
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    public function destroy(Laporan $laporan)
    {
        Gate::authorize('delete', $laporan);

        foreach ([$laporan->foto, $laporan->foto_penyelesaian] as $file) {
            if ($file) {
                Storage::disk(Laporan::FOTO_DISK)->delete($file);
            }
        }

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
