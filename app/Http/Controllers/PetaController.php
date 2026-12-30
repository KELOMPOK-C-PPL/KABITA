<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Services\PetaLaporanService;
use App\Support\KabupatenBandung;
use Illuminate\Http\Request;

class PetaController extends Controller
{
    public function __construct(private readonly PetaLaporanService $petaLaporanService)
    {
    }

    /**
     * Menampilkan peta persebaran laporan masalah (FR-19 / SCRUM-50)
     */
    public function index()
    {
        $kategoris = Kategori::all();
        $wilayahs = collect(KabupatenBandung::kecamatan())
            ->map(fn (string $nama) => (object) ['nama' => $nama])
            ->sortBy('nama')
            ->values();

        $allowedStatuses = Laporan::STATUS_PUBLIK;
        $ringkasan = [
            'total'        => Laporan::whereIn('status', $allowedStatuses)->count(),
            'diverifikasi' => Laporan::where('status', 'diverifikasi')->count(),
            'diproses'     => Laporan::where('status', 'diproses')->count(),
            'selesai'      => Laporan::where('status', 'selesai')->count(),
        ];

        return view('peta.index', compact('kategoris', 'wilayahs', 'ringkasan'));
    }

    /**
     * API data laporan untuk peta interaktif Leaflet (FR-17, FR-18, FR-19 / SCRUM-50)
     */
    public function data(Request $request)
    {
        return response()->json($this->petaLaporanService->data($request));
    }

    /**
     * Melihat detail titik laporan publik pada peta (FR-10, FR-19, FR-30 / SCRUM-50)
     */
    public function show($id)
    {
        $laporan = Laporan::with(['kategori', 'user', 'komentars.user', 'verifikasi.administrator'])
            ->untukPeta()
            ->findOrFail($id);

        return view('peta.show', compact('laporan'));
    }
}
