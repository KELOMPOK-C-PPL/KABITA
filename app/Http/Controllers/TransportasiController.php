<?php

namespace App\Http\Controllers;

use App\Models\Transportasi;
use App\Support\TransportasiFilters;
use Illuminate\Http\Request;

class TransportasiController extends Controller
{
    /**
     * Menampilkan informasi rute, jadwal, dan status operasional transportasi umum (FR-21, FR-22, FR-26)
     */
    public function index(Request $request)
    {
        ['q' => $q, 'tipe' => $tipe, 'status' => $status] = TransportasiFilters::fromRequest($request);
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
    public function show(Request $request, Transportasi $transportasi)
    {
        abort_unless($transportasi->is_active, 404);

        $filters = array_filter(TransportasiFilters::fromRequest($request), fn ($value) => $value !== '');
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT);
        if ($page > 1) {
            $filters['page'] = $page;
        }

        return view('transportasi.show', compact('transportasi', 'filters'));
    }
}
