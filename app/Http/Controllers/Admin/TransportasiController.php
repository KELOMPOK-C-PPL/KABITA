<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transportasi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransportasiController extends Controller
{
    private const ROUTE_INDEX = 'admin.transportasi.index';
    private const RULE_STRING_255 = 'required|string|max:255';
    private const RULE_STRING_100 = 'required|string|max:100';

    private function validationRules(): array
    {
        return [
            'nama_moda'              => self::RULE_STRING_255,
            'tipe'                   => ['required', Rule::in(Transportasi::TYPES)],
            'kode_trayek'            => self::RULE_STRING_100,
            'rute_asal'              => self::RULE_STRING_255,
            'rute_tujuan'            => self::RULE_STRING_255,
            'titik_pemberhentian'    => [
                'bail', 'required', 'string',
                function (string $attribute, string $value, \Closure $fail) {
                    if (Transportasi::parseStops(" $value ") === []) {
                        $fail('Masukkan setidaknya satu nama halte.');
                    }
                },
            ],
            'jadwal_operasional'     => self::RULE_STRING_255,
            'tarif'                  => self::RULE_STRING_100,
            'status_operasional'     => ['required', Rule::in(Transportasi::STATUSES)],
            'keterangan_operasional' => 'nullable|string',
            'is_active'              => 'boolean',
        ];
    }

    private function validateTransportasi(Request $request): array
    {
        $validated = $request->validate($this->validationRules());
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    private function stringQueryParam(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
    /**
     * Menampilkan daftar transportasi umum untuk dikelola Admin (FR-24)
     */
    public function index(Request $request)
    {
        $q = $this->stringQueryParam($request, 'q');
        $status = $this->stringQueryParam($request, 'status');
        $status = in_array($status, Transportasi::STATUSES, true) ? $status : '';

        $tipe = $this->stringQueryParam($request, 'tipe');
        $tipe = in_array($tipe, Transportasi::TYPES, true) ? $tipe : '';

        $visibility = $this->stringQueryParam($request, 'visibility');
        $visibility = in_array($visibility, ['public', 'hidden'], true) ? $visibility : '';

        $query = Transportasi::query()
            ->when($visibility !== '', fn ($query) => $query->where('is_active', $visibility === 'public'))
            ->ofType($tipe)
            ->search($q)
            ->withStatus($status);

        $filters = array_filter(compact('q', 'status', 'tipe', 'visibility'), fn ($value) => $value !== '');
        $transportasis = $query->orderBy('nama_moda')->orderBy('id')->paginate(10)->appends($filters);

        return view('admin.transportasi.index', compact('transportasis', 'q', 'status', 'tipe', 'visibility', 'filters'));
    }

    public function create()
    {
        return view('admin.transportasi.create');
    }

    /**
     * Menyimpan data transportasi baru (FR-24, FR-25)
     */
    public function store(Request $request)
    {
        $validated = $this->validateTransportasi($request);

        Transportasi::create($validated);

        return redirect()->route(self::ROUTE_INDEX)->with('success', 'Data transportasi berhasil ditambahkan!');
    }

    public function edit(Transportasi $transportasi)
    {
        return view('admin.transportasi.edit', compact('transportasi'));
    }

    /**
     * Memperbarui data transportasi, rute, jadwal, dan status operasional (FR-24, FR-25, FR-26)
     */
    public function update(Request $request, Transportasi $transportasi)
    {
        $validated = $this->validateTransportasi($request);

        $transportasi->update($validated);

        return redirect()->route(self::ROUTE_INDEX)->with('success', 'Data transportasi berhasil diperbarui!');
    }

    public function destroy(Transportasi $transportasi)
    {
        $transportasi->delete();
        return redirect()->route(self::ROUTE_INDEX)->with('success', 'Data transportasi berhasil dihapus!');
    }
}
