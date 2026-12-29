<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Laporan;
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
        $allowedStatuses = Laporan::STATUS_PUBLIK;

        $query = Laporan::with(['kategori', 'user'])
            ->withCount('komentars')
            ->whereIn('status', $allowedStatuses)
            ->whereIn('wilayah', KabupatenBandung::kecamatan());

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%")
                    ->orWhere('wilayah', 'like', "%{$q}%")
                    ->orWhere('alamat_detail', 'like', "%{$q}%")
                    ->orWhere('kode_tiket', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status') && in_array($request->status, $allowedStatuses, true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('wilayah')) {
            $query->where('wilayah', $request->wilayah);
        }

        if ($request->filled('keparahan') && in_array($request->keparahan, ['rendah', 'sedang', 'tinggi'], true)) {
            $query->where('tingkat_keparahan', $request->keparahan);
        }

        $canSeeTicket = auth()->check();
        $laporans = $query->latest()->get()->map(function (Laporan $laporan) use ($canSeeTicket) {
            $showTicket = $canSeeTicket && (auth()->id() === $laporan->user_id || auth()->user()->isAdminOrDinas());

            return [
                'id'                => $laporan->id,
                'kode_tiket'        => $showTicket ? $laporan->kode_tiket : null,
                'judul'             => $laporan->judul ?? 'Laporan Masalah #' . $laporan->id,
                'latitude'          => $laporan->latitude,
                'longitude'         => $laporan->longitude,
                'kategori'          => $laporan->kategori->nama_kategori ?? 'Umum',
                'dinas'             => $laporan->kategori->dinas_terkait ?? null,
                'warna'             => $laporan->kategori->warna ?? '#0052CC',
                'ikon'              => $laporan->kategori->ikon ?? '📍',
                'wilayah'           => $laporan->wilayah,
                'alamat_detail'     => $laporan->alamat_detail,
                'deskripsi'         => mb_strlen($laporan->deskripsi) > 120 ? mb_substr($laporan->deskripsi, 0, 120) . '...' : $laporan->deskripsi,
                'status'            => $laporan->status,
                'status_label'      => $laporan->status_label,
                'tindak_lanjut'     => $laporan->tindak_lanjut,
                'tingkat_keparahan' => $laporan->tingkat_keparahan,
                'tanggal'           => $laporan->created_at?->format('d M Y') ?? '-',
                'pelapor'           => $laporan->nama_pelapor_display,
                'foto'              => $laporan->foto ? asset('storage/' . $laporan->foto) : null,
                'url'               => route('peta.show', $laporan->id),
                'komentar_count'    => $laporan->komentars_count,
            ];
        });

        return response()->json($laporans);
    }

    /**
     * Melihat detail titik laporan publik pada peta (FR-10, FR-19, FR-30 / SCRUM-50)
     */
    public function show($id)
    {
        $laporan = Laporan::with(['kategori', 'user', 'komentars.user', 'verifikasi.administrator'])
            ->whereIn('status', Laporan::STATUS_PUBLIK)
            ->whereIn('wilayah', KabupatenBandung::kecamatan())
            ->findOrFail($id);

        return view('peta.show', compact('laporan'));
    }
}
