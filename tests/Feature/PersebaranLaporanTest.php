<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * SCRUM-50: Melihat Persebaran Laporan (FR-19)
 */
class PersebaranLaporanTest extends TestCase
{
    use DatabaseMigrations;

    private User $warga;
    private Kategori $katBanjir;
    private Kategori $katJalan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warga = User::create([
            'name' => 'Warga Peta',
            'email' => 'warga_peta@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        Wilayah::create([
            'nama' => 'Dayeuhkolot',
            'tipe' => 'Kecamatan',
            'kode_pos' => '40257',
        ]);

        Wilayah::create([
            'nama' => 'Coblong',
            'tipe' => 'Kecamatan',
            'kode_pos' => '40132',
        ]);

        $this->katBanjir = Kategori::create([
            'nama_kategori' => 'Banjir & Genangan Air',
            'dinas_terkait' => 'Badan Penanggulangan Bencana Daerah (BPBD)',
            'ikon' => '🌊',
            'warna' => '#3B82F6',
        ]);

        $this->katJalan = Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
            'ikon' => '🕳️',
            'warna' => '#EF4444',
        ]);
    }

    /** SCRUM-50 / FR-19: Halaman peta persebaran laporan dapat diakses publik */
    public function test_pengunjung_bisa_membuka_halaman_peta_persebaran_laporan(): void
    {
        $response = $this->get(route('peta.index'));

        $response->assertStatus(200);
        $response->assertSee('Filter Peta:');
        $response->assertSee('Lapor Cepat');
        $response->assertSee('Dayeuhkolot');
        $response->assertSee('Banjir & Genangan Air');
    }

    /** SCRUM-50 / FR-19: Endpoint JSON data peta hanya mengembalikan laporan terverifikasi/diproses/selesai */
    public function test_api_data_peta_hanya_mengembalikan_laporan_terverifikasi(): void
    {
        Laporan::create([
            'kode_tiket' => 'KBT-2026MAP1',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katBanjir->id,
            'judul' => 'Genangan Air Jalan Raya Dayeuhkolot',
            'latitude' => -6.9765,
            'longitude' => 107.6318,
            'wilayah' => 'Dayeuhkolot',
            'deskripsi' => 'Air merendam jalan setinggi 30 cm.',
            'tingkat_keparahan' => 'tinggi',
            'status' => 'diverifikasi',
        ]);

        Laporan::create([
            'kode_tiket' => 'KBT-2026MAP2',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katJalan->id,
            'judul' => 'Laporan Pending Belum Diverifikasi',
            'latitude' => -6.8879,
            'longitude' => 107.6145,
            'wilayah' => 'Coblong',
            'deskripsi' => 'Laporan ini masih pending.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);

        $response = $this->getJson(route('peta.data'));

        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonFragment([
            'judul' => 'Genangan Air Jalan Raya Dayeuhkolot',
            'kode_tiket' => null,
        ]);
        $response->assertJsonMissing(['judul' => 'Laporan Pending Belum Diverifikasi']);

        $ownerResponse = $this->actingAs($this->warga)->getJson(route('peta.data'));
        $ownerResponse->assertStatus(200);
        $ownerResponse->assertJsonFragment([
            'judul' => 'Genangan Air Jalan Raya Dayeuhkolot',
            'kode_tiket' => 'KBT-2026MAP1',
        ]);
    }

    /** SCRUM-50 / FR-19: Filter peta berdasarkan wilayah, kategori, dan kata kunci / kode tiket */
    public function test_api_data_peta_dapat_difilter_berdasarkan_wilayah_dan_kategori(): void
    {
        Laporan::create([
            'kode_tiket' => 'KBT-2026BJR1',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katBanjir->id,
            'judul' => 'Banjir Bojongsoang',
            'latitude' => -6.9765,
            'longitude' => 107.6318,
            'wilayah' => 'Dayeuhkolot',
            'deskripsi' => 'Genangan banjir.',
            'tingkat_keparahan' => 'tinggi',
            'status' => 'diproses',
        ]);

        Laporan::create([
            'kode_tiket' => 'KBT-2026JLN2',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katJalan->id,
            'judul' => 'Jalan Berlubang Baleendah',
            'latitude' => -7.02,
            'longitude' => 107.60,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Lubang jalan.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'diverifikasi',
        ]);

        $resWilayah = $this->getJson(route('peta.data', ['wilayah' => 'Dayeuhkolot']));
        $resWilayah->assertStatus(200);
        $resWilayah->assertJsonCount(1);
        $resWilayah->assertJsonFragment(['judul' => 'Banjir Bojongsoang']);

        $resKategori = $this->getJson(route('peta.data', ['kategori_id' => $this->katJalan->id]));
        $resKategori->assertStatus(200);
        $resKategori->assertJsonCount(1);
        $resKategori->assertJsonFragment(['judul' => 'Jalan Berlubang Baleendah']);

        $resTiket = $this->getJson(route('peta.data', ['q' => 'KBT-2026JLN2']));
        $resTiket->assertStatus(200);
        $resTiket->assertJsonCount(1);
        $resTiket->assertJsonFragment(['judul' => 'Jalan Berlubang Baleendah']);
    }

    /** SCRUM-50 / FR-19: Detail titik laporan di peta mendukung laporan warga maupun tamu (guest) */
    public function test_pengunjung_bisa_melihat_detail_titik_laporan_di_peta(): void
    {
        $laporan = Laporan::create([
            'kode_tiket' => 'KBT-2026GST1',
            'user_id' => null,
            'nama_pelapor' => 'Rina Pelapor Tamu',
            'kategori_id' => $this->katBanjir->id,
            'judul' => 'Genangan Banjir Soreang',
            'latitude' => -7.025,
            'longitude' => 107.519,
            'wilayah' => 'Dayeuhkolot',
            'alamat_detail' => 'Depan Kantor Kecamatan',
            'deskripsi' => 'Detail kondisi genangan banjir di lapangan.',
            'tingkat_keparahan' => 'tinggi',
            'status' => 'diverifikasi',
        ]);

        $response = $this->get(route('peta.show', $laporan->id));

        $response->assertStatus(200);
        $response->assertSee('Genangan Banjir Soreang');
        $response->assertDontSee('KBT-2026GST1');
        $response->assertSee('Rina Pelapor Tamu');
        $response->assertSee('Badan Penanggulangan Bencana Daerah (BPBD)');
    }
}
