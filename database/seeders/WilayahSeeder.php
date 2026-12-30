<?php
namespace Database\Seeders;

use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        $wilayahList = [
            [
                'nama' => 'Coblong',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40132',
                'deskripsi' => 'Wilayah pusat pendidikan, dekat kampus ITB dan Unpad Dipatiukur.',
            ],
            [
                'nama' => 'Dayeuhkolot',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40257',
                'deskripsi' => 'Wilayah perbatasan selatan, dekat Telkom University, rawan genangan air.',
            ],
            [
                'nama' => 'Sukajadi',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40161',
                'deskripsi' => 'Kawasan komersial dan pemukiman padat Bandung Utara.',
            ],
            [
                'nama' => 'Lengkong',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40261',
                'deskripsi' => 'Kawasan pusat kota dengan mobilitas transportasi tinggi.',
            ],
            [
                'nama' => 'Cidadap',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40142',
                'deskripsi' => 'Kawasan perbukitan dan jalur wisata Ciumbuleuit-Lembang.',
            ],
            [
                'nama' => 'Kiaracondong',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40283',
                'deskripsi' => 'Kawasan perlintasan kereta api dan pemukiman padat.',
            ],
            [
                'nama' => 'Antapani',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40291',
                'deskripsi' => 'Kawasan pemukiman terencana di wilayah Bandung Timur.',
            ],
            [
                'nama' => 'Sumur Bandung',
                'tipe' => 'Kecamatan',
                'kode_pos' => '40111',
                'deskripsi' => 'Jantung kota Bandung (Alun-alun & Asia Afrika).',
            ],
        ];

        foreach ($wilayahList as $wilayah) {
            Wilayah::firstOrCreate(
                ['nama' => $wilayah['nama']],
                $wilayah
            );
        }
    }
}
