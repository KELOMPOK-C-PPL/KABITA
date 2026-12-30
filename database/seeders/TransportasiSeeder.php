<?php
namespace Database\Seeders;

use App\Models\Transportasi;
use Illuminate\Database\Seeder;

class TransportasiSeeder extends Seeder
{
    public function run(): void
    {
        $transportasiList = [
            [
                'nama_moda' => 'Trans Metro Bandung (TMB) K-1',
                'tipe' => 'Bus',
                'kode_trayek' => 'TMB Koridor 1',
                'rute_asal' => 'Terminal Cicaheum',
                'rute_tujuan' => 'Terminal Leuwipanjang',
                'titik_pemberhentian' => 'Cicaheum - Ahmad Yani - Kosambi - Alun-Alun Bandung - Kebon Kelapa - Terminal Leuwipanjang',
                'jadwal_operasional' => '05:30 - 20:30 WIB (Setiap 10-15 Menit)',
                'tarif' => 'Rp 4.000',
                'status_operasional' => 'normal',
                'keterangan_operasional' => 'Armada beroperasi penuh (14 bus aktif). Estimasi waktu tempuh lancar.',
                'is_active' => true,
            ],
            [
                'nama_moda' => 'Trans Metro Pasundan (TMP 2D)',
                'tipe' => 'Bus',
                'kode_trayek' => 'TMP Koridor 2',
                'rute_asal' => 'Alun-Alun Bandung',
                'rute_tujuan' => 'Kota Baru Parahyangan (Padalarang)',
                'titik_pemberhentian' => 'Alun-alun Bandung - Sudirman - Rajawali - Cimahi - Padalarang - IKEA Kota Baru Parahyangan',
                'jadwal_operasional' => '05:00 - 21:00 WIB (Setiap 12 Menit)',
                'tarif' => 'Rp 4.900 (Non-Tunai / Tap)',
                'status_operasional' => 'normal',
                'keterangan_operasional' => 'Operasional tepat waktu, pembayaran wajib kartu e-money / QRIS.',
                'is_active' => true,
            ],
            [
                'nama_moda' => 'Feeder KCIC Whoosh Bandung',
                'tipe' => 'Kereta',
                'kode_trayek' => 'Feeder Padalarang-Bandung',
                'rute_asal' => 'Stasiun Hub Padalarang',
                'rute_tujuan' => 'Stasiun Utama Bandung',
                'titik_pemberhentian' => 'Stasiun Padalarang - Stasiun Cimahi - Stasiun Bandung Kota',
                'jadwal_operasional' => '06:15 - 22:30 WIB (Terkoneksi Kedatangan Whoosh)',
                'tarif' => 'Gratis (Termasuk Tiket Whoosh)',
                'status_operasional' => 'normal',
                'keterangan_operasional' => 'Beroperasi mulus, waktu tempuh 18 menit tanpa macet.',
                'is_active' => true,
            ],
            [
                'nama_moda' => 'Angkot Trayek 08 Cicaheum - Leuwipanjang',
                'tipe' => 'Angkot',
                'kode_trayek' => 'AK-08',
                'rute_asal' => 'Terminal Cicaheum',
                'rute_tujuan' => 'Terminal Leuwipanjang',
                'titik_pemberhentian' => 'Cicaheum - Kiara Condong - Buah Batu - Moh. Toha - Leuwipanjang',
                'jadwal_operasional' => '05:00 - 22:00 WIB (Fleksibel)',
                'tarif' => 'Rp 5.000 - Rp 8.000',
                'status_operasional' => 'terkendala',
                'keterangan_operasional' => 'Kepadatan arus lalu lintas tinggi di persimpangan Kiaracondong - Soekarno Hatta.',
                'is_active' => true,
            ],
            [
                'nama_moda' => 'Trans Metro Pasundan (TMP 3D)',
                'tipe' => 'Bus',
                'kode_trayek' => 'TMP Koridor 3',
                'rute_asal' => 'Baleendah',
                'rute_tujuan' => 'BEC (Bandung Electronic Center)',
                'titik_pemberhentian' => 'Baleendah - Dayeuhkolot - Telkom University - Moh Toha - ITC Kebon Kelapa - Purnawarman BEC',
                'jadwal_operasional' => '05:00 - 20:00 WIB (Setiap 15 Menit)',
                'tarif' => 'Rp 4.900',
                'status_operasional' => 'perbaikan',
                'keterangan_operasional' => 'Sebagian armada dialihkan rute alternatif karena genangan air di Dayeuhkolot.',
                'is_active' => true,
            ],
        ];

        foreach ($transportasiList as $transportasi) {
            Transportasi::firstOrCreate(
                ['nama_moda' => $transportasi['nama_moda']],
                $transportasi
            );
        }
    }
}
