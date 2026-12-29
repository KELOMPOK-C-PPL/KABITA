<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Komentar;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * SCRUM-50: Data peta menyertakan jumlah komentar tiap laporan (FR-19)
 */
class PetaJumlahKomentarTest extends TestCase
{
    use DatabaseMigrations;

    public function test_data_peta_menyertakan_jumlah_komentar_setiap_laporan(): void
    {
        $warga = User::create([
            'name' => 'Warga Peta',
            'email' => 'warga_peta@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'nama_kategori' => 'Banjir & Genangan Air',
            'dinas_terkait' => 'Dinas Sumber Daya Air Kabupaten Bandung',
            'ikon' => '🌊',
            'warna' => '#3B82F6',
        ]);

        $laporan = Laporan::create([
            'kode_tiket' => 'KBT-2026KMT1',
            'user_id' => $warga->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Genangan Air Dayeuhkolot',
            'latitude' => -6.9765,
            'longitude' => 107.6318,
            'wilayah' => 'Dayeuhkolot',
            'deskripsi' => 'Air merendam jalan.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'diverifikasi',
        ]);

        Komentar::create(['laporan_id' => $laporan->id, 'user_id' => $warga->id, 'isi' => 'Mohon segera ditangani.']);
        Komentar::create(['laporan_id' => $laporan->id, 'user_id' => $warga->id, 'isi' => 'Air makin tinggi.']);

        $response = $this->getJson(route('peta.data'));

        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonFragment(['kode_tiket' => 'KBT-2026KMT1', 'komentar_count' => 2]);
    }
}
