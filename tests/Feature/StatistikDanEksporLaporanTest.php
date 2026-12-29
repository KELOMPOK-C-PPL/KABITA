<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * SCRUM-37: Melihat Statistik Laporan (FR-20)
 * SCRUM-38: Mengekspor Data Laporan (FR-31)
 */
class StatistikDanEksporLaporanTest extends TestCase
{
    use DatabaseMigrations;

    private User $admin;
    private User $dinasDlh;
    private User $warga;
    private Kategori $katSampah;
    private Kategori $katJalan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin KABITA',
            'email' => 'admin_stat@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->dinasDlh = User::create([
            'name' => 'Petugas DLH',
            'email' => 'dlh_stat@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'dinas',
            'instansi' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
            'is_active' => true,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Pelapor',
            'email' => 'warga_stat@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->katSampah = Kategori::create([
            'nama_kategori' => 'Sampah Liar',
            'dinas_terkait' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
            'ikon' => '🗑️',
            'warna' => '#F59E0B',
        ]);

        $this->katJalan = Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
            'ikon' => '🕳️',
            'warna' => '#EF4444',
        ]);

        Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katSampah->id,
            'judul' => 'Tumpukan Sampah Pasar Baleendah',
            'latitude' => -6.99,
            'longitude' => 107.63,
            'wilayah' => 'Dayeuhkolot',
            'deskripsi' => 'Sampah menumpuk di pinggir jalan pasar.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'diproses',
        ]);

        Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katJalan->id,
            'judul' => 'Jalan Berlubang Raya Kopo',
            'latitude' => -6.95,
            'longitude' => 107.58,
            'wilayah' => 'Coblong',
            'deskripsi' => 'Lubang dalam di jalan utama.',
            'tingkat_keparahan' => 'tinggi',
            'status' => 'selesai',
        ]);
    }

    /** FR-20: Admin dapat melihat halaman statistik laporan (kompatibel SQLite & MySQL) */
    public function test_admin_bisa_melihat_statistik_laporan_di_dashboard(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Laporan per Kategori');
        $response->assertSee('Tren Laporan 6 Bulan Terakhir');
        $response->assertSee('Tumpukan Sampah Pasar Baleendah');
        $response->assertSee('Jalan Berlubang Raya Kopo');
    }

    /** FR-20: Grafik tren memuat enam bulan berurutan dan setiap grafik hanya muncul satu kali */
    public function test_grafik_tren_memuat_enam_bulan_berurutan_dan_tidak_ganda(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        $content = $response->getContent();
        $awal = now()->startOfMonth()->subMonths(5);

        for ($i = 0; $i < 6; $i++) {
            $bulan = $awal->copy()->addMonths($i)->format('Y-m');
            $this->assertStringContainsString('"bulan":"' . $bulan . '"', $content);
        }

        $this->assertSame(1, substr_count($content, 'id="chart-kategori"'));
        $this->assertSame(1, substr_count($content, 'id="chart-tren"'));
    }

    /** FR-20: Akun Dinas hanya melihat statistik sesuai instansinya */
    public function test_dinas_hanya_melihat_statistik_sesuai_instansi(): void
    {
        $response = $this->actingAs($this->dinasDlh)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Tumpukan Sampah Pasar Baleendah');
        $response->assertDontSee('Jalan Berlubang Raya Kopo');
    }

    /** SCRUM-38 / FR-31: Ekspor CSV oleh Dinas otomatis terfilter sesuai instansi */
    public function test_ekspor_csv_oleh_dinas_hanya_memuat_laporan_instansinya(): void
    {
        $response = $this->actingAs($this->dinasDlh)->get(route('admin.laporan.export'));

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString('Tumpukan Sampah Pasar Baleendah', $content);
        $this->assertStringNotContainsString('Jalan Berlubang Raya Kopo', $content);
    }

    /** SCRUM-38 / FR-31: Judul berawalan karakter rumus diberi tanda petik pada CSV */
    public function test_ekspor_csv_mengamankan_judul_berawalan_rumus(): void
    {
        Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katSampah->id,
            'judul' => '=HYPERLINK("http://contoh.test","klik")',
            'latitude' => -6.99,
            'longitude' => 107.63,
            'wilayah' => 'Dayeuhkolot',
            'deskripsi' => 'Uji keamanan ekspor.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'diproses',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.export'));

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringNotContainsString(',"=HYPERLINK', $content);
    }

    /** SCRUM-38 / FR-31: Teks berisi garis miring dan tanda kutip tidak bisa memecah sel menjadi rumus */
    public function test_ekspor_csv_tidak_bisa_dipecah_dengan_garis_miring_dan_tanda_kutip(): void
    {
        $judul = 'Sampah \",=1+1,"';

        Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->katSampah->id,
            'judul' => $judul,
            'latitude' => -6.99,
            'longitude' => 107.63,
            'wilayah' => 'Dayeuhkolot',
            'deskripsi' => 'Uji pemecahan sel.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);

        $content = $this->actingAs($this->admin)
            ->get(route('admin.laporan.export', ['status' => 'pending']))
            ->streamedContent();

        // Dibaca seperti Excel/Sheets: garis miring bukan karakter escape
        $aliran = fopen('php://memory', 'w+');
        fwrite($aliran, $content);
        rewind($aliran);
        fgetcsv($aliran, null, ',', '"', '');
        $baris = fgetcsv($aliran, null, ',', '"', '');
        fclose($aliran);

        $this->assertCount(13, $baris);
        $this->assertSame($judul, $baris[1]);
    }

    /** SCRUM-38 / FR-31: Ekspor mengikuti filter tipe pelapor dan pencarian kode tiket seperti di layar */
    public function test_ekspor_csv_mengikuti_filter_tamu_dan_kode_tiket(): void
    {
        Laporan::create([
            'kode_tiket' => 'KBT-TAMU01',
            'nama_pelapor' => 'Dewi Tamu',
            'kategori_id' => $this->katSampah->id,
            'judul' => 'Sampah Laporan Tamu',
            'latitude' => -6.99,
            'longitude' => 107.63,
            'wilayah' => 'Dayeuhkolot',
            'deskripsi' => 'Laporan tanpa akun.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);

        foreach ([['tipe_pelapor' => 'tamu'], ['q' => 'KBT-TAMU01']] as $filter) {
            $content = $this->actingAs($this->admin)
                ->get(route('admin.laporan.export', $filter))
                ->streamedContent();

            $this->assertStringContainsString('Sampah Laporan Tamu', $content);
            $this->assertStringContainsString('Dewi Tamu', $content);
            $this->assertStringNotContainsString('Jalan Berlubang Raya Kopo', $content);
        }
    }

    /** SCRUM-38: Filter tidak bisa dipakai dinas untuk mengambil data instansi lain */
    public function test_dinas_tidak_bisa_mengambil_data_instansi_lain_lewat_filter(): void
    {
        foreach ([['kategori_id' => $this->katJalan->id], ['q' => 'Kopo'], ['wilayah' => 'Coblong']] as $filter) {
            $content = $this->actingAs($this->dinasDlh)
                ->get(route('admin.laporan.export', $filter))
                ->streamedContent();

            $this->assertStringNotContainsString('Jalan Berlubang Raya Kopo', $content);
        }
    }

    /** SCRUM-37/38: Warga dan pengunjung tidak bisa membuka statistik maupun ekspor */
    public function test_warga_dan_tamu_tidak_bisa_membuka_statistik_dan_ekspor(): void
    {
        foreach (['admin.dashboard', 'admin.laporan.export'] as $rute) {
            $this->get(route($rute))->assertRedirect(route('login'));
        }

        foreach (['admin.dashboard', 'admin.laporan.export'] as $rute) {
            $this->actingAs($this->warga)->get(route($rute))->assertForbidden();
        }
    }

    /** SCRUM-38: Parameter filter berbentuk array ditolak dengan rapi, bukan error 500 */
    public function test_parameter_filter_berbentuk_array_tidak_membuat_error_server(): void
    {
        foreach (['admin.laporan.export', 'admin.laporan.index'] as $rute) {
            foreach (['q', 'status', 'kategori_id', 'wilayah'] as $param) {
                $this->actingAs($this->admin)
                    ->get(route($rute, [$param => ['x']]))
                    ->assertSessionHasErrors($param);
            }
        }
    }

    /** SCRUM-37: Nama dan warna kategori berisi kode HTML tidak dijalankan di dashboard */
    public function test_nama_dan_warna_kategori_berbahaya_tidak_dijalankan_di_dashboard(): void
    {
        $this->katSampah->update([
            'nama_kategori' => '</script><img src=x onerror=alert(1)>',
            'warna' => 'red"><b>',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee('<img src=x', false);
        $response->assertDontSee('red\u0022', false);
        $response->assertSee('${escapeHtml(d.label)}', false);
        $response->assertDontSee('${d.label}', false);
    }

    /** SCRUM-37: Pilihan kategori milik dinas hanya berisi kategori instansinya */
    public function test_dropdown_kategori_dinas_hanya_berisi_kategori_instansinya(): void
    {
        $this->actingAs($this->dinasDlh)
            ->get(route('admin.laporan.index'))
            ->assertViewHas('kategoris', fn ($kategoris) => $kategoris->pluck('id')->all() === [$this->katSampah->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index'))
            ->assertViewHas('kategoris', fn ($kategoris) => $kategoris->count() === 2);
    }

    /** SCRUM-38 / FR-31: Admin dapat mengekspor CSV dengan filter status dan wilayah */
    public function test_admin_bisa_ekspor_csv_dengan_filter_status_dan_wilayah(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.export', [
            'status' => 'selesai',
            'wilayah' => 'Coblong',
        ]));

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString('ID Laporan', $content);
        $this->assertStringContainsString('Jalan Berlubang Raya Kopo', $content);
        $this->assertStringNotContainsString('Tumpukan Sampah Pasar Baleendah', $content);
    }
}
