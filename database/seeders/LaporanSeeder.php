<?php

namespace Database\Seeders;

use App\Models\Laporan;
use App\Models\Verifikasi;
use App\Models\Notifikasi;
use Illuminate\Database\Seeder;

class LaporanSeeder extends Seeder
{
    public function seed(
        $admin,
        $warga1,
        $warga2,
        $warga3,
        $katBanjir,
        $katJalan,
        $katMacet,
        $katSampah
    ): void {
        // Laporan 1: Selesai Ditangani
        $lap1 = Laporan::updateOrCreate(
            ['latitude' => -6.976500, 'longitude' => 107.631800],
            [
                'user_id' => $warga1->id,
                'kategori_id' => $katBanjir->id,
                'judul' => 'Genangan Air dan Banjir Rendam Jalan Akses Bojongsoang',
                'wilayah' => 'Dayeuhkolot',
                'deskripsi' => 'Genangan air setinggi 40-60 cm merendam badan jalan raya setelah hujan deras selama 2 jam. Kendaraan roda dua mogok dan akses menuju gerbang kampus terhambat.',
                'tingkat_keparahan' => 'tinggi',
                'status' => 'selesai',
                'tindak_lanjut' => 'Dinas SDA dan Bina Marga telah mengoperasikan 2 unit pompa air berkapasitas besar dan normalisasi gorong-gorong. Genangan air telah surut total dan arus lalu lintas kembali lancar.',
                'tanggal_selesai' => now()->subDay(),
                'created_at' => now()->subDays(3),
            ]
        );

        Verifikasi::updateOrCreate(
            ['laporan_id' => $lap1->id],
            [
                'administrator_id' => $admin->id,
                'status' => 'diverifikasi',
                'tanggal_verifikasi' => now()->subDays(3)->addHours(2),
            ]
        );

        Notifikasi::firstOrCreate(
            ['user_id' => $warga1->id, 'laporan_id' => $lap1->id],
            [
                'judul' => 'Laporan Selesai Ditangani',
                'pesan' => 'Laporan Anda mengenai banjir Bojongsoang telah selesai ditindaklanjuti oleh dinas terkait.',
                'is_read' => false,
            ]
        );

        // Laporan 2: Sedang Diproses
        $lap2 = Laporan::updateOrCreate(
            ['latitude' => -6.918200, 'longitude' => 107.649200],
            [
                'user_id' => $warga1->id,
                'kategori_id' => $katJalan->id,
                'judul' => 'Aspal Amblas dan Berlubang Bahayakan Pengendara Motor',
                'wilayah' => 'Kiaracondong',
                'deskripsi' => 'Lubang aspal berdiameter 1 meter dengan kedalaman 15 cm sangat membahayakan pengendara motor saat malam hari minim penerangan.',
                'tingkat_keparahan' => 'tinggi',
                'status' => 'diproses',
                'tindak_lanjut' => 'Tim Unit Reaksi Cepat PU Kota Bandung sedang melakukan penambalan aspal sementara dan pemasangan rambu peringatan keselamatan kerja.',
                'created_at' => now()->subDays(2),
            ]
        );

        Verifikasi::updateOrCreate(
            ['laporan_id' => $lap2->id],
            [
                'administrator_id' => $admin->id,
                'status' => 'diverifikasi',
                'tanggal_verifikasi' => now()->subDays(2)->addHours(1),
            ]
        );

        Notifikasi::firstOrCreate(
            ['user_id' => $warga1->id, 'laporan_id' => $lap2->id],
            [
                'judul' => 'Laporan Sedang Diproses',
                'pesan' => 'Laporan perbaikan aspal di Kiaracondong sedang dalam proses penanganan oleh petugas lapangan.',
                'is_read' => false,
            ]
        );

        // Laporan 3: Terverifikasi
        $lap3 = Laporan::updateOrCreate(
            ['latitude' => -6.887900, 'longitude' => 107.614500],
            [
                'user_id' => $warga2->id,
                'kategori_id' => $katMacet->id,
                'judul' => 'Kemacetan Kronis Simpang Cikapayang Menuju Dago Bawah',
                'wilayah' => 'Coblong',
                'deskripsi' => 'Kemacetan kronis dari arah Cikapayang menuju Dago Bawah akibat penyempitan jalan dan angkot ngetem sembarangan.',
                'tingkat_keparahan' => 'sedang',
                'status' => 'diverifikasi',
                'tindak_lanjut' => 'Laporan telah diverifikasi oleh administrator dan diteruskan ke Dinas Perhubungan untuk ploting petugas pengatur arus lalu lintas.',
                'created_at' => now()->subDay(),
            ]
        );

        Verifikasi::updateOrCreate(
            ['laporan_id' => $lap3->id],
            [
                'administrator_id' => $admin->id,
                'status' => 'diverifikasi',
                'tanggal_verifikasi' => now()->subDay()->addHours(3),
            ]
        );

        // Laporan 4: Menunggu Verifikasi
        Laporan::updateOrCreate(
            ['latitude' => -6.915000, 'longitude' => 107.658000],
            [
                'user_id' => $warga2->id,
                'kategori_id' => $katSampah->id,
                'judul' => 'Penumpukan Sampah Liar Sepanjang Bahu Jalan Raya',
                'wilayah' => 'Antapani',
                'deskripsi' => 'Tumpukan sampah liar menumpuk di bahu jalan raya sepanjang 20 meter menimbulkan aroma tak sedap dan mengundang lalat.',
                'tingkat_keparahan' => 'sedang',
                'status' => 'pending',
                'created_at' => now()->subHours(3),
            ]
        );

        // Laporan 5: Ditolak
        $lapTolak = Laporan::updateOrCreate(
            ['latitude' => -6.917500, 'longitude' => 107.619100],
            [
                'user_id' => $warga3->id,
                'kategori_id' => $katBanjir->id,
                'judul' => 'Kabar Hoax Banjir Bandang di Alun-Alun',
                'wilayah' => 'Sumur Bandung',
                'deskripsi' => 'Ada banjir bandang menenggelamkan gedung tinggi di alun-alun Bandung.',
                'tingkat_keparahan' => 'tinggi',
                'status' => 'ditolak',
                'created_at' => now()->subDays(4),
            ]
        );

        Verifikasi::updateOrCreate(
            ['laporan_id' => $lapTolak->id],
            [
                'administrator_id' => $admin->id,
                'status' => 'ditolak',
                'alasan_penolakan' => 'Hasil verifikasi faktual tim patroli lapangan menunjukkan informasi tidak akurat / hoax.',
                'tanggal_verifikasi' => now()->subDays(4)->addHours(1),
            ]
        );
    }
}
