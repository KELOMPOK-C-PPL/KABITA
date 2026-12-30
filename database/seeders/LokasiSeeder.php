<?php
namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Lokasi;
use Illuminate\Database\Seeder;

class LokasiSeeder extends Seeder
{
    public function run(): void
    {
        $katMacet = Kategori::where('nama_kategori', 'Lalu Lintas / Kemacetan')->firstOrFail();
        $katBanjir = Kategori::where('nama_kategori', 'Banjir & Genangan Air')->firstOrFail();
        $katPermukiman = Kategori::where('nama_kategori', 'Kawasan Padat / Kumuh')->firstOrFail();

        $lokasi1 = Lokasi::firstOrCreate(
            ['nama' => 'Titik Gerbang 1 Telkom University'],
            [
                'alamat' => 'Jl. Telekomunikasi No. 1, Sukapura, Dayeuhkolot',
                'wilayah' => 'Dayeuhkolot',
                'latitude' => -6.974026,
                'longitude' => 107.630328,
                'deskripsi' => 'Landmark pintu gerbang utama Telkom University, titik acuan mahasiswa mencari hunian kos di sekitar Sukapura & Bojongsoang.',
                'harga_per_bulan' => null,
                'kontak' => '(022) 7564108',
                'is_active' => true,
            ]
        );

        $lokasi1->kategoris()->syncWithoutDetaching([
            $katMacet->id,
            $katBanjir->id,
        ]);

        $lokasi2 = Lokasi::firstOrCreate(
            ['nama' => 'Kos Graha Dago Asri'],
            [
                'alamat' => 'Jl. Tubagus Ismail VII No. 14, Coblong',
                'wilayah' => 'Coblong',
                'latitude' => -6.885120,
                'longitude' => 107.619840,
                'deskripsi' => 'Kos strategis dekat kampus ITB dan Unpad Dipatiukur, kamar mandi dalam, WiFi fiber optic, bebas banjir.',
                'harga_per_bulan' => '1750000',
                'kontak' => '081223344556',
                'is_active' => true,
            ]
        );

        $lokasi2->kategoris()->syncWithoutDetaching([
            $katPermukiman->id,
        ]);
    }
}
