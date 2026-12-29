<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Transportasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProposalFunctionalRequirementsTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected User $warga;
    protected Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_test@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Test',
            'email' => 'warga_test@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Uji Coba',
            'ikon' => '🧪',
            'warna' => '#10B981',
            'slug' => 'uji-coba',
        ]);
    }

    /** FR-5: Melihat Dashboard Utama (Publik) */
    public function test_pengunjung_bisa_melihat_dashboard_utama(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('Dasbor Pelaporan Masalah Wilayah');
    }

    /** FR-21, FR-22, FR-26: Informasi & Pencarian Transportasi (Publik) */
    public function test_pengunjung_bisa_melihat_dan_mencari_transportasi(): void
    {
        $transport = Transportasi::create($this->dataTransportasi());

        $response = $this->get(route('transportasi.index'));
        $response->assertStatus(200);
        $response->assertSee('Bus Uji Coba K-1');

        // Pencarian rute (FR-22)
        $searchResponse = $this->get(route('transportasi.index', ['q' => 'Terminal A']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Terminal A');

        // Detail rute (FR-23)
        $detailResponse = $this->get(route('transportasi.show', $transport->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Halte 1');
    }

    public function test_pencarian_transportasi_mengabaikan_kata_kunci_berbentuk_array(): void
    {
        $transport = Transportasi::create($this->dataTransportasi());

        $this->get(route('transportasi.index', ['q' => ['Terminal A']]))
            ->assertOk()
            ->assertSee($transport->nama_moda);
    }

    public function test_detail_rute_menampilkan_nama_halte_bertanda_hubung_secara_utuh(): void
    {
        $transport = Transportasi::create(array_replace($this->dataTransportasi(), [
            'titik_pemberhentian' => 'Cicaheum - Alun-Alun Bandung - Leuwipanjang',
        ]));

        $this->get(route('transportasi.show', $transport))
            ->assertOk()
            ->assertSeeTextInOrder(['Cicaheum', 'Alun-Alun Bandung', 'Leuwipanjang']);
    }

    public function test_admin_bisa_mengatur_visibilitas_transportasi_di_daftar_publik(): void
    {
        $data = $this->dataTransportasi();
        $kontrolAktif = 'type="checkbox" name="is_active" value="1" checked';

        $this->actingAs($this->admin)->get(route('admin.transportasi.create'))
            ->assertOk()->assertSee($kontrolAktif, false);
        $this->post(route('admin.transportasi.store'), $data + ['is_active' => '1'])
            ->assertRedirect(route('admin.transportasi.index'));

        $transport = Transportasi::sole();
        $edit = route('admin.transportasi.edit', $transport);
        $update = route('admin.transportasi.update', $transport);
        $daftarPublik = route('transportasi.index');
        $this->get($daftarPublik)->assertSee($transport->nama_moda);
        $this->get($edit)->assertOk()->assertSee($kontrolAktif, false);
        $this->put($update, $data + ['is_active' => '1'])
            ->assertRedirect(route('admin.transportasi.index'));
        $this->get($daftarPublik)->assertSee($transport->nama_moda);

        $this->put($update, $data + ['is_active' => '0'])
            ->assertRedirect(route('admin.transportasi.index'));
        $this->get($daftarPublik)->assertDontSee($transport->nama_moda);
        $this->get($edit)->assertOk()->assertDontSee($kontrolAktif, false);

        $this->put($update, $data + ['is_active' => '1'])
            ->assertRedirect(route('admin.transportasi.index'));
        $this->get($daftarPublik)->assertSee($transport->nama_moda);
    }

    public function test_pengunjung_bisa_memfilter_transportasi_yang_tidak_beroperasi(): void
    {
        $normal = Transportasi::create($this->dataTransportasi());
        $tidakBeroperasi = Transportasi::create(array_replace($this->dataTransportasi(), [
            'nama_moda' => 'Bus Uji Coba K-2',
            'kode_trayek' => 'BUS-02',
            'status_operasional' => 'tidak_beroperasi',
        ]));

        $this->get(route('transportasi.index', ['status' => 'tidak_beroperasi']))
            ->assertOk()
            ->assertSee('<option value="tidak_beroperasi" selected>', false)
            ->assertSee($tidakBeroperasi->nama_moda)
            ->assertDontSee($normal->nama_moda);
    }

    public function test_filter_transportasi_mengabaikan_nilai_tipe_dan_status_yang_tidak_valid(): void
    {
        $transport = Transportasi::create($this->dataTransportasi());

        $this->get(route('transportasi.index', [
            'tipe' => 'Pesawat',
            'status' => 'tidak_dikenal',
        ]))
            ->assertOk()
            ->assertSee($transport->nama_moda);
    }

    public function test_transportasi_tidak_aktif_tidak_dapat_dibuka_dari_halaman_publik(): void
    {
        $transport = Transportasi::create(array_replace($this->dataTransportasi(), [
            'is_active' => false,
        ]));

        $this->get(route('transportasi.show', $transport))
            ->assertNotFound();
    }

    public function test_admin_menolak_tipe_dan_status_transportasi_yang_tidak_valid(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.transportasi.store'), array_replace($this->dataTransportasi(), [
                'tipe' => 'Pesawat',
                'status_operasional' => 'tidak_dikenal',
            ]))
            ->assertSessionHasErrors(['tipe', 'status_operasional']);

        $this->assertDatabaseCount('transportasis', 0);
    }

    private function dataTransportasi(): array
    {
        return [
            'nama_moda' => 'Bus Uji Coba K-1',
            'tipe' => 'Bus',
            'kode_trayek' => 'BUS-01',
            'rute_asal' => 'Terminal A',
            'rute_tujuan' => 'Terminal B',
            'titik_pemberhentian' => 'Halte 1 - Halte 2 - Halte 3',
            'jadwal_operasional' => '06:00 - 20:00 WIB',
            'tarif' => 'Rp 4.000',
            'status_operasional' => 'normal',
        ];
    }

    /** FR-32: Menampilkan Informasi Layanan (Publik) */
    public function test_pengunjung_bisa_melihat_informasi_layanan(): void
    {
        $response = $this->get(route('informasi-layanan.index'));
        $response->assertStatus(200);
        $response->assertSee('Panduan Penggunaan Layanan KABITA');
    }

    /** FR-4: Manajemen Profil (Warga & Admin) */
    public function test_warga_bisa_mengakses_dan_mengubah_profil(): void
    {
        $response = $this->actingAs($this->warga)->get(route('profil.edit'));
        $response->assertStatus(200);

        $updateResponse = $this->actingAs($this->warga)->put(route('profil.update'), [
            'name' => 'Warga Test Updated',
            'email' => $this->warga->email,
        ]);
        $updateResponse->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $this->warga->id, 'name' => 'Warga Test Updated']);
    }

    /** FR-6, FR-7, FR-8: Membuat Laporan Masalah (Warga) */
    public function test_warga_bisa_membuat_laporan_masalah(): void
    {
        Storage::fake('public');
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $response = $this->actingAs($this->warga)->post(route('warga.laporan.store'), [
            'foto' => UploadedFile::fake()->createWithContent('bukti.png', $png1x1),
            'judul' => 'Jalan Rusak Berlubang di Depan Balai Desa',
            'kategori_id' => $this->kategori->id,
            'latitude' => -7.02,
            'longitude' => 107.60,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Terdapat lubang besar sedalam 15 cm yang sangat membahayakan pengendara motor saat malam hari.',
            'tingkat_keparahan' => 'tinggi',
        ]);

        $response->assertRedirect(route('warga.laporan.index'));
        $this->assertDatabaseHas('laporans', [
            'user_id' => $this->warga->id,
            'judul' => 'Jalan Rusak Berlubang di Depan Balai Desa',
            'status' => 'pending',
        ]);
    }

    /** FR-14, FR-15, FR-29: Admin Memperbarui Status, Mencatat Tindak Lanjut, dan Notifikasi Otomatis */
    public function test_admin_bisa_update_status_tindak_lanjut_dan_mengirim_notifikasi(): void
    {
        $laporan = Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Pipa Saluran Air Pecah',
            'latitude' => -7.02,
            'longitude' => 107.60,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Air meluap ke badan jalan dari pipa yang bocor.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.laporan.update-status', $laporan->id), [
            'status' => 'diproses',
            'tindak_lanjut' => 'Petugas PDAM sedang melakukan perbaikan pipa di lokasi.',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('laporans', [
            'id' => $laporan->id,
            'status' => 'diproses',
            'tindak_lanjut' => 'Petugas PDAM sedang melakukan perbaikan pipa di lokasi.',
        ]);

        // Cek notifikasi terkirim ke warga (FR-29)
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->warga->id,
            'laporan_id' => $laporan->id,
        ]);
    }

    public function test_tanggal_selesai_mengikuti_status_laporan(): void
    {
        $tanggalLama = now()->subWeek()->startOfSecond();
        $laporan = Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Saluran Air Tersumbat',
            'latitude' => -7.02,
            'longitude' => 107.60,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Saluran air perlu diperiksa kembali.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'diproses',
            'tindak_lanjut' => 'Petugas sedang memeriksa saluran.',
            'tanggal_selesai' => $tanggalLama,
        ]);

        $this->get(route('peta.show', $laporan))->assertOk()->assertDontSee('Selesai ditangani pada');
        $this->actingAs($this->warga)->get(route('warga.laporan.show', $laporan))
            ->assertOk()->assertDontSee('Ditandai selesai pada');
        $this->actingAs($this->admin)->get(route('admin.laporan.show', $laporan))
            ->assertOk()->assertDontSee('Penanganan dinyatakan selesai pada');
        $ekspor = $this->get(route('admin.laporan.export'))->assertOk()->streamedContent();
        $this->assertStringNotContainsString($tanggalLama->format('Y-m-d H:i:s'), $ekspor);

        $update = route('admin.laporan.update-status', $laporan);
        $this->put($update, ['status' => 'selesai', 'tindak_lanjut' => 'Saluran dibersihkan.'])
            ->assertSessionHas('success');
        $tanggalSelesai = $laporan->refresh()->tanggal_selesai;
        $this->assertTrue($tanggalSelesai->gt($tanggalLama));

        $this->travel(1)->day();
        $this->put($update, ['status' => 'selesai', 'tindak_lanjut' => 'Catatan diperbarui.'])
            ->assertSessionHas('success');
        $this->assertEquals($tanggalSelesai, $laporan->refresh()->tanggal_selesai);

        $this->put($update, ['status' => 'diproses', 'tindak_lanjut' => 'Saluran tersumbat lagi.'])
            ->assertSessionHas('success');
        $this->assertNull($laporan->refresh()->tanggal_selesai);

        $this->put($update, ['status' => 'selesai', 'tindak_lanjut' => 'Saluran dibersihkan kembali.'])
            ->assertSessionHas('success');
        $this->assertTrue($laporan->refresh()->tanggal_selesai->gt($tanggalSelesai));
    }

    /** FR-31: Ekspor Data Laporan (Admin) */
    public function test_admin_bisa_mengekspor_data_laporan_ke_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.export'));
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    /** FR-28: Pengunjung / Warga Tidak Boleh Mengakses Rute Admin */
    public function test_pembatasan_hak_akses_admin(): void
    {
        // Pengunjung (guest) dialihkan ke login
        $guestResponse = $this->get(route('admin.dashboard'));
        $guestResponse->assertRedirect(route('login'));

        // Warga dilarang akses rute admin (403 Forbidden)
        $wargaResponse = $this->actingAs($this->warga)->get(route('admin.dashboard'));
        $wargaResponse->assertStatus(403);
    }
}
