<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\LaporanStatusLog;
use App\Models\Wilayah;
use App\Services\KabupatenBandungService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuestLaporanController extends Controller
{
    const DEFAULT_KECAMATAN = KabupatenBandungService::KECAMATAN;

    private function getDaftarWilayah(): array
    {
        $fromDb = Wilayah::pluck('nama')->toArray();

        return array_unique(array_merge($fromDb, self::DEFAULT_KECAMATAN));
    }

    public function create(Request $request)
    {
        $kategoris = Kategori::all();
        $kecamatan = $this->getDaftarWilayah();
        $initLat   = $request->query('lat', KabupatenBandungService::DEFAULT_LAT);
        $initLng   = $request->query('lng', KabupatenBandungService::DEFAULT_LNG);

        return view('guest.laporan.form', compact('kategoris', 'kecamatan', 'initLat', 'initLng'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul'             => 'nullable|string|min:5|max:255',
            'kategori_id'       => 'required|exists:kategoris,id',
            'deskripsi'         => 'required|string|min:10|max:2000',
            'wilayah'           => 'required|string|max:100',
            'alamat_detail'     => 'nullable|string|max:255',
            'latitude'          => 'required|numeric|between:-90,90',
            'longitude'         => 'required|numeric|between:-180,180',
            'foto'              => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'tingkat_keparahan' => 'nullable|in:rendah,sedang,tinggi',
            'nama_pelapor'      => 'nullable|string|max:100',
            'kontak_pelapor'    => 'nullable|string|max:100',
        ], [
            'kategori_id.required' => 'Silakan pilih salah satu kategori permasalahan.',
            'deskripsi.required'   => 'Deskripsi kejadian wajib diisi.',
            'deskripsi.min'        => 'Deskripsi kejadian minimal 10 karakter.',
            'wilayah.required'     => 'Wilayah kecamatan wajib dipilih.',
            'latitude.required'    => 'Titik lokasi pada peta belum ditentukan.',
            'longitude.required'   => 'Titik lokasi pada peta belum ditentukan.',
        ]);

        if (!KabupatenBandungService::isInside((float)$validated['latitude'], (float)$validated['longitude'])) {
            return back()->withErrors([
                'latitude' => 'Titik lokasi berada di luar wilayah Kabupaten Bandung. Kabita hanya melayani pelaporan khusus untuk wilayah Kabupaten Bandung.',
            ])->withInput();
        }

        $kategori = Kategori::findOrFail($validated['kategori_id']);
        $judul = $request->filled('judul')
            ? $validated['judul']
            : ($kategori->nama_kategori . ' di ' . $validated['wilayah']);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('fotos', 'public');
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
            'status'            => 'pending',
        ]);

        LaporanStatusLog::create([
            'laporan_id'  => $laporan->id,
            'changed_by'  => Auth::id(),
            'status_dari' => null,
            'status_ke'   => 'pending',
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
}
