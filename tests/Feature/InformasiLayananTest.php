<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Transportasi;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * SCRUM-51: Menampilkan Informasi Layanan (FR-32)
 */
class InformasiLayananTest extends TestCase
{
    use DatabaseMigrations;

    /** SCRUM-51 / FR-32: Pengunjung publik dapat membuka halaman Informasi Layanan dan melihat panduan Lapor Cepat + FAQ */
    public function test_pengunjung_dapat_melihat_panduan_dan_faq_informasi_layanan(): void
    {
        $response = $this->get(route('informasi-layanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Panduan Penggunaan Layanan KABITA');
        $response->assertSee('Lapor Cepat / Masuk Akun');
        $response->assertSee('Pertanyaan Umum (FAQ) Layanan KABITA');
        $response->assertSee(route('guest.laporan.create'), false);
        $response->assertSee(route('peta.index'), false);
        $response->assertSee(route('transportasi.index'), false);
    }

    /** SCRUM-51 / FR-32: Informasi layanan menampilkan kategori + dinas terkait dan ringkasan data live dari database */
    public function test_informasi_layanan_menampilkan_kategori_dinas_dan_metrik_live(): void
    {
        $kategori = Kategori::create([
            'nama_kategori' => 'Drainase Tersumbat',
            'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
            'ikon' => '🚰',
            'warna' => '#0EA5E9',
        ]);

        Wilayah::create([
            'nama' => 'Soreang',
            'tipe' => 'Kecamatan',
            'kode_pos' => '40911',
        ]);

        Transportasi::create([
            'nama_moda' => 'Angkot Soreang - Leuwi Panjang',
            'tipe' => 'Angkot',
            'kode_trayek' => 'KBT-01',
            'rute_asal' => 'Terminal Soreang',
            'rute_tujuan' => 'Terminal Leuwi Panjang',
            'titik_pemberhentian' => 'Soreang - Kopo - Leuwi Panjang',
            'jadwal_operasional' => '05:30 - 21:00 WIB',
            'tarif' => 'Rp 7.000',
            'status_operasional' => 'normal',
            'is_active' => true,
        ]);

        Laporan::create([
            'kode_tiket' => 'KBT-2026INF1',
            'kategori_id' => $kategori->id,
            'judul' => 'Saluran Air Mampet Soreang',
            'latitude' => -7.0250,
            'longitude' => 107.5190,
            'wilayah' => 'Soreang',
            'deskripsi' => 'Saluran air mampet depan pasar.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'selesai',
        ]);

        Laporan::create([
            'kode_tiket' => 'KBT-2026INF2',
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Pending Tidak Dihitung',
            'latitude' => -7.0260,
            'longitude' => 107.5200,
            'wilayah' => 'Soreang',
            'deskripsi' => 'Masih menunggu verifikasi.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);

        $response = $this->get(route('informasi-layanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Drainase Tersumbat');
        $response->assertSee('Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung');
        $response->assertSee('1 Kategori Masalah');
        $response->assertSeeText('31 Wilayah Kecamatan');
        $response->assertSee('1 Rute Transportasi Aktif');
        $response->assertSee('1 Laporan Dipublikasikan (1 Tuntas)');
    }

    /** SCRUM-51: Panduan dan FAQ sesuai aturan Lapor Cepat serta halaman Lacak Laporan */
    public function test_panduan_menyebut_isian_wajib_dan_menautkan_lacak_laporan(): void
    {
        $response = $this->get(route('informasi-layanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Apa saja yang wajib diisi pada Lapor Cepat?');
        $response->assertSeeText('unggah foto bukti (wajib)');
        $response->assertSeeText('Judul (minimal 5 karakter)');
        $response->assertSeeText('Tidak Beroperasi');
        $response->assertSee(route('guest.laporan.lacak'), false);
    }

    /** SCRUM-51: Jumlah kecamatan mengikuti cakupan Kabupaten Bandung walau data master wilayah usang */
    public function test_jumlah_kecamatan_tidak_bergantung_pada_data_master_wilayah(): void
    {
        foreach (['Coblong', 'Lengkong'] as $nama) {
            Wilayah::create(['nama' => $nama, 'tipe' => 'Kecamatan', 'kode_pos' => '40100']);
        }

        $response = $this->get(route('informasi-layanan.index'));

        $response->assertStatus(200);
        $response->assertViewHas('totalWilayah', 31);
        $response->assertSeeText('31 Wilayah Kecamatan');
    }
}
