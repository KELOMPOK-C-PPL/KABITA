<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Wilayah;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    private const ROUTE_INDEX = 'admin.wilayah.index';

    private function validationRules(?Wilayah $wilayah = null): array
    {
        $uniqueRule = $wilayah ? 'unique:wilayahs,nama,' . $wilayah->id : 'unique:wilayahs,nama';

        return [
            'nama'      => 'required|string|max:255|' . $uniqueRule,
            'tipe'      => 'required|in:Kecamatan,Kelurahan,Desa,Kota/Kabupaten',
            'kode_pos'  => 'nullable|string|max:10',
            'deskripsi' => 'nullable|string',
        ];
    }
    /**
     * Menampilkan daftar wilayah (FR-34)
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'tipe' => 'nullable|in:Kecamatan,Kelurahan,Desa,Kota/Kabupaten',
        ]);

        $query = Wilayah::query();

        if (! empty($filters['q'])) {
            $query->where('nama', 'like', '%' . trim($filters['q']) . '%');
        }

        if (! empty($filters['tipe'])) {
            $query->where('tipe', $filters['tipe']);
        }

        $wilayahs = $query->orderBy('nama')->paginate(10)->withQueryString();

        $wilayahDipakai = Laporan::whereIn('wilayah', $wilayahs->pluck('nama'))
            ->distinct()
            ->pluck('wilayah')
            ->all();

        return view('admin.wilayah.index', compact('wilayahs', 'wilayahDipakai'));
    }

    public function create()
    {
        return view('admin.wilayah.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules());

        Wilayah::create($validated);

        return redirect()->route(self::ROUTE_INDEX)->with('success', 'Data wilayah berhasil ditambahkan!');
    }

    public function edit(Wilayah $wilayah)
    {
        return view('admin.wilayah.edit', compact('wilayah'));
    }

    public function update(Request $request, Wilayah $wilayah)
    {
        $validated = $request->validate($this->validationRules($wilayah));

        $wilayah->update($validated);

        return redirect()->route(self::ROUTE_INDEX)->with('success', 'Data wilayah berhasil diperbarui!');
    }

    public function destroy(Wilayah $wilayah)
    {
        if (Laporan::where('wilayah', $wilayah->nama)->exists()) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Wilayah tidak dapat dihapus karena sudah dipakai oleh laporan.');
        }

        $wilayah->delete();
        return redirect()->route(self::ROUTE_INDEX)->with('success', 'Data wilayah berhasil dihapus!');
    }
}
