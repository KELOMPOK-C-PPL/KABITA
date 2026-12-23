<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        $query = Wilayah::query();

        if ($request->filled('q')) {
            $query->where('nama', 'like', "%{$request->q}%");
        }

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->tipe);
        }

        $wilayahs = $query->orderBy('nama')->paginate(10)->withQueryString();

        return view('admin.wilayah.index', compact('wilayahs'));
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
        $wilayah->delete();
        return redirect()->route(self::ROUTE_INDEX)->with('success', 'Data wilayah berhasil dihapus!');
    }
}
