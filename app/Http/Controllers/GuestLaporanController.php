<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Services\LaporanSubmissionService;
use App\Services\LaporanWilayahService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuestLaporanController extends Controller
{
    public function __construct(
        private readonly LaporanSubmissionService $submissionService,
        private readonly LaporanWilayahService $wilayahService,
    ) {
    }

    private function validationMessages(): array
    {
        return [
            'judul.required'       => 'Judul laporan wajib diisi.',
            'judul.min'            => 'Judul laporan minimal 5 karakter.',
            'kategori_id.required' => 'Silakan pilih salah satu kategori permasalahan.',
            'deskripsi.required'   => 'Deskripsi kejadian wajib diisi.',
            'deskripsi.min'        => 'Deskripsi kejadian minimal 10 karakter.',
            'wilayah.required'     => 'Wilayah kecamatan wajib dipilih.',
            'latitude.required'    => 'Titik lokasi pada peta belum ditentukan.',
            'longitude.required'   => 'Titik lokasi pada peta belum ditentukan.',
            'foto.required'        => 'Foto bukti wajib diunggah.',
        ] + Laporan::fotoValidationMessages();
    }

    public function create(Request $request)
    {
        $kategoris = Kategori::all();
        $kecamatan = $this->wilayahService->daftarWilayah();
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

        if (! $this->wilayahService->isWithinServiceBounds($latitude, $longitude)) {
            return response()->json(['message' => 'Di luar batas Kabupaten Bandung.'], 422);
        }

        $data = $this->wilayahService->reverseAddress($latitude, $longitude, 6);
        if (! is_array($data)) {
            return response()->json(['address' => null, 'display_name' => null], 503);
        }

        return response()->json([
            'address'      => $data['address'] ?? [],
            'display_name' => $data['display_name'] ?? '',
        ]);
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
            'foto'              => Laporan::requiredFotoValidationRule(),
            'tingkat_keparahan' => 'nullable|in:rendah,sedang,tinggi',
            'nama_pelapor'      => 'nullable|string|max:100',
            'kontak_pelapor'    => 'nullable|string|max:100',
        ], $this->validationMessages());
        $this->wilayahService->ensurePoint(
            $validated['wilayah'],
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        $kategori = Kategori::findOrFail($validated['kategori_id']);
        $laporan = $this->submissionService->create([
            'user_id'           => Auth::id(),
            'nama_pelapor'      => $validated['nama_pelapor'] ?? null,
            'kontak_pelapor'    => $validated['kontak_pelapor'] ?? null,
            'kategori_id'       => $kategori->id,
            'judul'             => $validated['judul'],
            'latitude'          => $validated['latitude'],
            'longitude'         => $validated['longitude'],
            'wilayah'           => $validated['wilayah'],
            'alamat_detail'     => $validated['alamat_detail'] ?? null,
            'deskripsi'         => $validated['deskripsi'],
            'tingkat_keparahan' => $validated['tingkat_keparahan'] ?? 'sedang',
        ], $request->file('foto'));

        return redirect()->route('guest.laporan.konfirmasi', $laporan->kode_tiket)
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
