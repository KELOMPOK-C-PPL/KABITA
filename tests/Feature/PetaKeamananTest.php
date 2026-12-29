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

    private function buatWarga(): User
    {
        return User::create([
            'name' => 'Warga Peta',
            'email' => 'warga_aman@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'warga',
            'is_active' => true,
        ]);
    }

    public function test_filter_peta_berbentuk_array_tidak_membuat_server_error(): void
    {
        $this->buatLaporan();

        foreach (['q', 'status', 'kategori_id', 'wilayah', 'keparahan'] as $kunci) {
            $this->getJson(route('peta.data', [$kunci => ['a', 'b']]))
                ->assertOk()
                ->assertJsonCount(1);
        }
    }

    public function test_filter_peta_tidak_bisa_memunculkan_laporan_pending(): void
    {
        $this->buatLaporan(['status' => Laporan::STATUS_PENDING]);

        $this->getJson(route('peta.data', ['status' => 'pending']))->assertOk()->assertJsonCount(0);
        $this->getJson(route('peta.data', ['q' => "' OR 1=1 --"]))->assertOk()->assertJsonCount(0);
    }

    public function test_tamu_tidak_bisa_berkomentar(): void
    {
        $laporan = $this->buatLaporan();

        $this->post(route('peta.komentar.store', $laporan), ['isi' => 'Halo semua'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('komentars', 0);
    }

    public function test_komentar_pada_laporan_yang_belum_publik_ditolak(): void
    {
        $warga = $this->buatWarga();

        foreach ([Laporan::STATUS_PENDING, Laporan::STATUS_DITOLAK] as $status) {
            $laporan = $this->buatLaporan(['status' => $status]);

            $this->actingAs($warga)
                ->post(route('peta.komentar.store', $laporan), ['isi' => 'Halo semua'])
                ->assertNotFound();
        }

        $this->assertDatabaseCount('komentars', 0);
    }

    public function test_komentar_dibatasi_sepuluh_kali_per_menit(): void
    {
        $warga = $this->buatWarga();
        $laporan = $this->buatLaporan();

        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($warga)
                ->post(route('peta.komentar.store', $laporan), ['isi' => "Komentar ke-$i"])
                ->assertRedirect();
        }

        $this->actingAs($warga)
            ->post(route('peta.komentar.store', $laporan), ['isi' => 'Komentar ke-11'])
            ->assertTooManyRequests();

        $this->assertDatabaseCount('komentars', 10);
    }

    public function test_ringkasan_peta_hanya_menghitung_laporan_kabupaten_bandung(): void
    {
        $this->buatLaporan();
        $this->buatLaporan(['wilayah' => 'Coblong']);

        $this->get(route('peta.index'))
            ->assertOk()
            ->assertViewHas('ringkasan', fn (array $ringkasan) => $ringkasan['total'] === 1);
    }

    public function test_peta_menyediakan_tempat_pesan_hasil_kosong_untuk_pengunjung(): void
    {
        $this->get(route('peta.index'))
            ->assertOk()
            ->assertSee('id="peta-pesan"', false)
            ->assertSee('Tidak ada laporan yang cocok dengan filter');
    }

    public function test_isian_komentar_tetap_ada_saat_validasi_gagal(): void
    {
        $warga = $this->buatWarga();
        $laporan = $this->buatLaporan();

        $this->actingAs($warga)
            ->from(route('peta.show', $laporan->id))
            ->followingRedirects()
            ->post(route('peta.komentar.store', $laporan), ['isi' => 'ab'])
            ->assertSee('Komentar minimal 3 karakter.')
            ->assertSee('value="ab"', false)
            ->assertSee('maxlength="1000"', false);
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
