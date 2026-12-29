<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Transportasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * KABITA - Melihat Dashboard Utama (FR-5)
 */
class DashboardUtamaTest extends TestCase
{
    use DatabaseMigrations;

    private function buatKategori(): Kategori
    {
        return Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'ikon' => '🕳️',
            'warna' => '#EF4444',
            'slug' => 'jalan-rusak',
        ]);
    }

    private function buatWarga(): User
    {
        return User::create([
            'name' => 'Warga Uji',
            'email' => 'warga_dashboard@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'warga',
            'is_active' => true,
        ]);
    }

    private function buatTransportasi(string $nama, string $status = 'normal'): Transportasi
    {
        return Transportasi::create([
            'nama_moda' => $nama,
            'tipe' => 'Bus',
            'kode_trayek' => 'T-' . strtoupper(substr(md5($nama), 0, 4)),
            'rute_asal' => 'Terminal A',
            'rute_tujuan' => 'Terminal B',
            'titik_pemberhentian' => 'Halte 1 - Halte 2',
            'jadwal_operasional' => '06:00 - 20:00 WIB',
            'tarif' => 'Rp 4.000',
            'status_operasional' => $status,
            'is_active' => true,
        ]);
    }

    public function test_dashboard_tampil_tanpa_data_dan_menampilkan_empty_state(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Belum ada laporan terverifikasi.');
        $response->assertSee('Belum ada data transportasi aktif.');
    }

    public function test_dashboard_tidak_menampilkan_data_palsu_statis(): void
    {
        $response = $this->get(route('home'));

        $response->assertDontSee('Trans Metro Bandung (K-1)');
        $response->assertDontSee('Banjir Dayeuhkolot');
        $response->assertDontSee('Jalan Rusak Kiaracondong');
    }

    public function test_dashboard_menampilkan_laporan_terverifikasi_asli(): void
    {
        $kategori = $this->buatKategori();
        $warga = $this->buatWarga();

        Laporan::create([
            'user_id' => $warga->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Lubang Besar Jalan Soekarno Hatta',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Lubang besar membahayakan pengendara.',
            'tingkat_keparahan' => 'tinggi',
            'status' => 'diproses',
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Lubang Besar Jalan Soekarno Hatta');
        $response->assertDontSee('Belum ada laporan terverifikasi.');
    }

    public function test_laporan_pending_tidak_tampil_di_dashboard_publik(): void
    {
        $kategori = $this->buatKategori();
        $warga = $this->buatWarga();

        Laporan::create([
            'user_id' => $warga->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Laporan Belum Diverifikasi',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Masih menunggu verifikasi admin.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertDontSee('Laporan Belum Diverifikasi');
    }

    public function test_dashboard_menampilkan_status_transportasi_terkendala(): void
    {
        $this->buatTransportasi('Bus Normal 1', 'normal');
        $this->buatTransportasi('Bus Terkendala 2', 'terkendala');

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Bus Terkendala 2');
        $response->assertSee('1 terkendala');
    }

    public function test_dashboard_memisahkan_jumlah_terkendala_perbaikan_dan_tidak_beroperasi(): void
    {
        $this->buatTransportasi('Bus Normal A', 'normal');
        $this->buatTransportasi('Bus Kendala B', 'terkendala');
        $this->buatTransportasi('Bus Bengkel C', 'perbaikan');
        $this->buatTransportasi('Bus Libur D', 'tidak_beroperasi');

        $response = $this->get(route('home'));

        $response->assertSee('1 terkendala');
        $response->assertSee('1 perbaikan');
        $response->assertSee('1 tidak beroperasi');
        $response->assertDontSee('3 terkendala');
        $response->assertViewHas('stats', fn (array $stats) => $stats['total_moda'] === 4 && $stats['moda_normal'] === 1);
    }

    private function buatLaporan(array $data = []): Laporan
    {
        return Laporan::create(array_merge([
            'kategori_id' => $this->buatKategori()->id,
            'judul' => 'Jalan Berlubang',
            'latitude' => -7.0,
            'longitude' => 107.6,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Perlu segera diperbaiki.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'diverifikasi',
        ], $data));
    }

    public function test_laporan_yang_tidak_bisa_dibuka_di_peta_tidak_ditautkan_di_beranda(): void
    {
        $laporan = $this->buatLaporan(['judul' => 'Laporan Luar Kecamatan', 'wilayah' => 'Kabupaten Bandung']);

        $this->get(route('peta.show', $laporan->id))->assertNotFound();
        $this->get(route('home'))
            ->assertDontSee('Laporan Luar Kecamatan')
            ->assertDontSee(route('peta.show', $laporan->id));
    }

    public function test_beranda_tidak_membocorkan_identitas_pelapor_dan_laporan_ditolak(): void
    {
        $this->buatLaporan(['nama_pelapor' => 'Nama Rahasia Pelapor', 'kontak_pelapor' => '081299998888']);
        Laporan::create([
            'kategori_id' => Kategori::first()->id,
            'judul' => 'Laporan Ditolak Admin',
            'latitude' => -7.0,
            'longitude' => 107.6,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Tidak valid.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'ditolak',
        ]);

        $this->get(route('home'))
            ->assertSee('Jalan Berlubang')
            ->assertDontSee('Nama Rahasia Pelapor')
            ->assertDontSee('081299998888')
            ->assertDontSee('Laporan Ditolak Admin');
    }

    public function test_beranda_meng_escape_teks_dari_pengguna(): void
    {
        $this->buatLaporan([
            'judul' => '<script>alert("judul")</script>',
            'deskripsi' => '<img src=x onerror=alert(1)>',
        ]);
        $this->buatTransportasi('<script>alert("moda")</script>');

        $this->get(route('home'))
            ->assertDontSee('<script>alert("judul")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<script>alert("moda")</script>', false)
            ->assertSee('<script>alert("judul")</script>');
    }

    /** Tujuan kartu "Lapor Masalah Warga"; menu di layout tidak ikut dihitung. */
    private function tautanKartuLapor(): string
    {
        $html = $this->get(route('home'))->getContent();
        preg_match('/<a href="([^"]+)"\s+class="group[^"]*hover:border-amber-400/', $html, $cocok);

        return $cocok[1] ?? '';
    }

    public function test_kartu_lapor_mengarahkan_tamu_ke_formulir_tanpa_login(): void
    {
        $this->assertSame(route('guest.laporan.create'), $this->tautanKartuLapor());
    }

    public function test_kartu_lapor_menyesuaikan_peran_pengguna(): void
    {
        $this->actingAs($this->buatWarga());
        $this->assertSame(route('warga.laporan.cepat'), $this->tautanKartuLapor());

        $this->actingAs(User::create([
            'name' => 'Admin Uji',
            'email' => 'admin_dashboard@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]));
        $this->assertSame(route('admin.dashboard'), $this->tautanKartuLapor());
    }
}
