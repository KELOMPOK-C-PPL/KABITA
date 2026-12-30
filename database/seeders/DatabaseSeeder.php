<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pengguna
        $this->call(UserSeeder::class);

        $admin = User::where('email', 'admin@kabita.id')->firstOrFail();
        $warga1 = User::where('email', 'warga@kabita.id')->firstOrFail();
        $warga2 = User::where('email', 'siti@kabita.id')->firstOrFail();
        $warga3 = User::where('email', 'budi@kabita.id')->firstOrFail();

        // 2. Data Master Wilayah
        $this->call(WilayahSeeder::class);

        // 3. Kategori Laporan
        $this->call(KategoriSeeder::class);

        $katMacet = Kategori::where(
            'nama_kategori',
            'Lalu Lintas / Kemacetan'
        )->firstOrFail();

        $katBanjir = Kategori::where(
            'nama_kategori',
            'Banjir & Genangan Air'
        )->firstOrFail();

        $katJalan = Kategori::where(
            'nama_kategori',
            'Jalan Rusak / Berlubang'
        )->firstOrFail();

        $katSampah = Kategori::where(
            'nama_kategori',
            'Sampah Liar'
        )->firstOrFail();

        $this->call(DinasSeeder::class);

        // 4. Data Master Transportasi Umum
        $this->call(TransportasiSeeder::class);

        // 5. Data Lokasi Kos & Landmark
        $this->call(LokasiSeeder::class);

        // 6. Data Laporan, Verifikasi, dan Notifikasi
        app(LaporanSeeder::class)->seed(
            $admin,
            $warga1,
            $warga2,
            $warga3,
            $katBanjir,
            $katJalan,
            $katMacet,
            $katSampah
        );
    }
}
