<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * SCRUM-50: Keamanan peta persebaran laporan publik
 */
class PetaKeamananTest extends TestCase
{
    use DatabaseMigrations;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang',
            'ikon' => '🕳️',
            'warna' => '#EF4444',
        ]);
    }

    private function buatLaporan(array $data = []): Laporan
    {
        return Laporan::create(array_merge([
            'kode_tiket' => Laporan::generateKodeTiket(),
            'kategori_id' => $this->kategori->id,
            'judul' => 'Jalan Berlubang',
            'latitude' => -7.025,
            'longitude' => 107.519,
            'wilayah' => 'Soreang',
            'deskripsi' => 'Lubang cukup dalam di tengah jalan.',
            'tingkat_keparahan' => 'sedang',
            'status' => Laporan::STATUS_DIVERIFIKASI,
        ], $data));
    }

    public function test_popup_peta_mengamankan_teks_laporan_sebelum_dirangkai(): void
    {
        $this->get(route('peta.index'))
            ->assertOk()
            ->assertSee('var l = amankanTeks(laporan);', false);
    }

    public function test_popup_detail_tidak_menyisipkan_nama_kategori_sebagai_html(): void
    {
        $this->kategori->update(['nama_kategori' => '<img src=x onerror=alert(1)>']);
        $laporan = $this->buatLaporan();

        $this->get(route('peta.show', $laporan->id))
            ->assertOk()
            ->assertDontSee('<img src=x', false)
            ->assertSee('label.textContent', false);
    }

    public function test_data_peta_tidak_membocorkan_kontak_pelapor(): void
    {
        $this->buatLaporan(['nama_pelapor' => 'Tamu', 'kontak_pelapor' => '081234567890']);

        $this->getJson(route('peta.data'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertDontSee('081234567890');
    }

    public function test_detail_laporan_yang_belum_publik_tidak_bisa_dibuka(): void
    {
        foreach ([Laporan::STATUS_PENDING, Laporan::STATUS_DITOLAK] as $status) {
            $laporan = $this->buatLaporan(['status' => $status]);

            $this->get(route('peta.show', $laporan->id))->assertNotFound();
        }
    }
}
