<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Wilayah;
use App\Support\KabupatenBandung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class GuestLaporanController extends Controller
{
    private function getDaftarWilayah(): array
    {
        return KabupatenBandung::kecamatan();
    }

    private function ensureKabupatenBandungPoint(array $validated): void
    {
        $errors = [];

        if (! in_array($validated['wilayah'], KabupatenBandung::kecamatan(), true)) {
            $errors['wilayah'] = 'Wilayah harus merupakan kecamatan di Kabupaten Bandung.';
        }

        if (! KabupatenBandung::containsInServiceBounds(
            (float) $validated['latitude'],
            (float) $validated['longitude']
        )) {
            $errors['latitude'] = 'Titik lokasi harus berada di dalam wilayah Kabupaten Bandung.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function create(Request $request)
    {
        $kategoris = Kategori::all();
        $kecamatan = $this->getDaftarWilayah();
        $initLat   = $request->query('lat', -7.02);
        $initLng   = $request->query('lng', 107.60);

        return view('guest.laporan.form', compact('kategoris', 'kecamatan', 'initLat', 'initLng'));
    }

    public function reverseWilayah(Request $request)
    {
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $latitude = (float) $validated['lat'];
        $longitude = (float) $validated['lng'];

        if (! KabupatenBandung::containsInServiceBounds($latitude, $longitude)) {
            return response()->json(['message' => 'Di luar batas Kabupaten Bandung.'], 422);
        }

        try {
            $cacheKey = sprintf(
                'kabita.reverse-wilayah.full.%s.%s',
                number_format($latitude, 5, '.', ''),
                number_format($longitude, 5, '.', '')
            );

            $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($latitude, $longitude) {
                $response = Http::withHeaders([
                    'User-Agent' => 'KABITA/1.0 (laporan warga)',
                ])
                    ->acceptJson()
                    ->timeout(6)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format'          => 'jsonv2',
                        'lat'             => $latitude,
                        'lon'             => $longitude,
                        'zoom'            => 18,
                        'addressdetails'  => 1,
                        'accept-language' => 'id',
                    ]);

                return $response->successful() ? $response->json() : null;
            });

            if (! is_array($data)) {
                return response()->json(['address' => null, 'display_name' => null], 503);
            }

            return response()->json([
                'address'      => $data['address'] ?? [],
                'display_name' => $data['display_name'] ?? '',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['address' => null, 'display_name' => null], 503);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul'             => 'required|string|min:5|max:255',
            'kategori_id'       => 'required|exists:kategoris,id',
            'deskripsi'         => 'required|string|min:10|max:2000',
            'wilayah'           => 'required|string|max:100',
            'alamat_detail'     => 'nullable|string|max:255',
            'latitude'          => 'required|numeric|between:-90,90',
            'longitude'         => 'required|numeric|between:-180,180',
            'foto'              => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'tingkat_keparahan' => 'nullable|in:rendah,sedang,tinggi',
            'nama_pelapor'      => 'nullable|string|max:100',
            'kontak_pelapor'    => 'nullable|string|max:100',
        ], [
            'judul.required'       => 'Judul laporan wajib diisi.',
            'judul.min'            => 'Judul laporan minimal 5 karakter.',
            'kategori_id.required' => 'Silakan pilih salah satu kategori permasalahan.',
            'deskripsi.required'   => 'Deskripsi kejadian wajib diisi.',
            'deskripsi.min'        => 'Deskripsi kejadian minimal 10 karakter.',
            'wilayah.required'     => 'Wilayah kecamatan wajib dipilih.',
            'latitude.required'    => 'Titik lokasi pada peta belum ditentukan.',
            'longitude.required'   => 'Titik lokasi pada peta belum ditentukan.',
            'foto.required'        => 'Foto bukti wajib diunggah.',
        ] + Laporan::fotoValidationMessages());
        $this->ensureKabupatenBandungPoint($validated);

        $kategori = Kategori::findOrFail($validated['kategori_id']);
        $judul = $validated['judul'];

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store(Laporan::FOTO_DIR, Laporan::FOTO_DISK);
        }

        $kodeTiket = Laporan::generateKodeTiket();

        $laporan = Laporan::create([
            'kode_tiket'        => $kodeTiket,
            'user_id'           => Auth::id(),
            'nama_pelapor'      => $validated['nama_pelapor'] ?? null,
            'kontak_pelapor'    => $validated['kontak_pelapor'] ?? null,
            'kategori_id'       => $kategori->id,
            'judul'             => $judul,
            'latitude'          => $validated['latitude'],
            'longitude'         => $validated['longitude'],
            'wilayah'           => $validated['wilayah'],
            'alamat_detail'     => $validated['alamat_detail'] ?? null,
            'deskripsi'         => $validated['deskripsi'],
            'foto'              => $fotoPath,
            'tingkat_keparahan' => $validated['tingkat_keparahan'] ?? 'sedang',
            'status'            => Laporan::STATUS_PENDING,
        ]);

        LaporanStatusLog::create([
            'laporan_id'  => $laporan->id,
            'changed_by'  => Auth::id(),
            'status_dari' => null,
            'status_ke'   => Laporan::STATUS_PENDING,
            'catatan'     => 'Laporan diterima sistem',
        ]);

        return redirect()->route('guest.laporan.konfirmasi', $kodeTiket)
            ->with('success', 'Laporan Anda berhasil dikirim dan masuk ke antrean verifikasi.');
    }

    public function konfirmasi(string $kode_tiket)
    {
        $laporan = Laporan::with('kategori')
            ->where('kode_tiket', strtoupper(trim($kode_tiket)))
            ->firstOrFail();

        return view('guest.laporan.konfirmasi', compact('laporan'));
    }

    public function lacakForm(Request $request)
    {
        if ($request->filled('kode')) {
            return redirect()->route('guest.laporan.lacak.hasil', strtoupper(trim((string) $request->query('kode'))));
        }

        return view('guest.laporan.lacak');
    }

    public function lacakHasil(string $kode_tiket)
    {
        $kode = strtoupper(trim($kode_tiket));
        $laporan = Laporan::with(['kategori', 'statusLogs.changedByUser', 'verifikasi'])
            ->where('kode_tiket', $kode)
            ->first();

        if (! $laporan) {
            return redirect()->route('guest.laporan.lacak')
                ->with('error', 'Kode tiket "' . $kode . '" tidak ditemukan. Periksa kembali kode tiket Anda.')
                ->withInput(['kode' => $kode]);
        }

        return view('guest.laporan.lacak', compact('laporan', 'kode'));
    }
}
