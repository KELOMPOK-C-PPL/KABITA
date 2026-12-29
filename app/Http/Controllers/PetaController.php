<?php

namespace App\Http\Controllers;

use App\Http\Resources\TitikPetaResource;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Support\FilterPeta;
use App\Support\KabupatenBandung;
use Illuminate\Http\Request;

class PetaController extends Controller
{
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

        // Hitungan awal memakai cakupan yang sama dengan titik di peta.
        $ringkasan = ['total' => Laporan::tayangPublik()->count()];

        foreach (Laporan::STATUS_PUBLIK as $status) {
            $ringkasan[$status] = Laporan::tayangPublik()->where('status', $status)->count();
        }

        return view('peta.index', compact('kategoris', 'wilayahs', 'ringkasan'));
    }

    /**
     * API data laporan untuk peta interaktif Leaflet (FR-17, FR-18, FR-19 / SCRUM-50)
     */
    public function data(Request $request)
    {
        $query = Laporan::with(['kategori', 'user'])->withCount('komentars')->tayangPublik();
        $laporans = FilterPeta::terapkan($query, $request)->latest()->get();

        return response()->json(TitikPetaResource::collection($laporans)->resolve($request));
    }

    /**
     * Melihat detail titik laporan publik pada peta (FR-10, FR-19, FR-30 / SCRUM-50)
     */
    public function show($id)
    {
        $laporan = Laporan::with(['kategori', 'user', 'komentars.user', 'verifikasi.administrator'])
            ->tayangPublik()
            ->findOrFail($id);

        return view('peta.show', compact('laporan'));
    }
}
