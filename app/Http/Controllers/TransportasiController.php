<?php

namespace App\Http\Controllers;

use App\Models\Transportasi;
use Illuminate\Http\Request;

class TransportasiController extends Controller
{
    private function stringQueryParam(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * Menampilkan informasi rute, jadwal, dan status operasional transportasi umum (FR-21, FR-22, FR-26)
     */
    public function index(Request $request)
    {
        $q = $this->stringQueryParam($request, 'q');
        $tipe = $this->stringQueryParam($request, 'tipe');
        $status = $this->stringQueryParam($request, 'status');

        $tipe = in_array($tipe, Transportasi::TYPES, true) ? $tipe : '';
        $status = in_array($status, Transportasi::STATUSES, true) ? $status : '';

        $query = Transportasi::query()
            ->active()
            ->search($q)
            ->ofType($tipe)
            ->withStatus($status);

        $filters = array_filter(compact('q', 'tipe', 'status'), fn ($value) => $value !== '');
        $transportasis = $query->orderBy('nama_moda')->orderBy('id')->paginate(12)->appends($filters);

        $counts = Transportasi::query()->active()
            ->selectRaw('status_operasional, COUNT(*) as jumlah')
            ->groupBy('status_operasional')
            ->pluck('jumlah', 'status_operasional');

        $stats = ['total' => $counts->sum()] + $counts->all() + array_fill_keys(Transportasi::STATUSES, 0);

        return view('transportasi.index', compact('transportasis', 'stats', 'q', 'tipe', 'status', 'filters'));
    }

    /**
     * Melihat detail rute & titik pemberhentian (FR-23)
     */
    public function show(Transportasi $transportasi)
    {
        abort_unless($transportasi->is_active, 404);

        return view('transportasi.show', compact('transportasi'));
    }
}
