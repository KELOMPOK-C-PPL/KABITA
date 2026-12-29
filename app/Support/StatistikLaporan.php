<?php

namespace App\Support;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Angka statistik laporan sesuai cakupan pengguna (FR-12, FR-31).
 * Admin melihat semua laporan, dinas hanya instansinya.
 */
final class StatistikLaporan
{
    private const WARNA_BAWAAN = '#6C3DE6';

    public function __construct(private readonly ?User $user)
    {
    }

    public function laporan(): Builder
    {
        return Laporan::query()->untukInstansi($this->user);
    }

    /** Jumlah laporan seluruhnya dan per status, cukup satu query. */
    public function ringkasan(): array
    {
        $perStatus = $this->laporan()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $ringkasan = ['total_laporan' => (int) $perStatus->sum()];

        foreach (Laporan::STATUSES as $status) {
            $ringkasan[$status] = (int) $perStatus->get($status, 0);
        }

        return $ringkasan;
    }

    public function perKategori(): Collection
    {
        return $this->laporan()
            ->with('kategori')
            ->selectRaw('kategori_id, count(*) as total')
            ->groupBy('kategori_id')
            ->get()
            ->map(fn (Laporan $baris) => $this->irisanKategori($baris))
            ->sortByDesc('total')
            ->values();
    }

    /** Enam bulan terakhir; bulan tanpa laporan tetap tampil bernilai 0. */
    public function perBulan(): Collection
    {
        $awalBulan = now()->startOfMonth()->subMonths(5);
        $jumlah = $this->laporan()
            ->where('created_at', '>=', $awalBulan)
            ->get(['created_at'])
            ->countBy(fn (Laporan $l) => ($l->created_at ?? now())->format('Y-m'));

        return collect(range(0, 5))->map(function (int $i) use ($awalBulan, $jumlah) {
            $bulan = $awalBulan->copy()->addMonths($i)->format('Y-m');

            return (object) ['bulan' => $bulan, 'total' => (int) ($jumlah[$bulan] ?? 0)];
        });
    }

    private function irisanKategori(Laporan $baris): array
    {
        $kategori = $baris->kategori;
        // Warna dipakai di atribut style, jadi hanya kode heksadesimal yang diteruskan
        $warnaSah = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $kategori?->warna);

        return [
            'label' => $kategori->nama_kategori ?? 'Lainnya',
            'total' => $baris->total,
            'warna' => $warnaSah ? $kategori->warna : self::WARNA_BAWAAN,
        ];
    }
}
