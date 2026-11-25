<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class Sprint1KelolaLaporanTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected User $dinas;
    protected User $warga;
    protected Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'      => 'Admin Sprint 1',
            'email'     => 'admin_sprint1@kabita.id',
            'password'  => bcrypt('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->dinas = User::create([
            'name'      => 'Petugas Dinas PU',
            'email'     => 'dinas_pu@kabita.id',
            'password'  => bcrypt('password'),
            'role'      => 'dinas',
            'instansi'  => 'Dinas Pekerjaan Umum',
            'is_active' => true,
        ]);

        $this->warga = User::create([
            'name'      => 'Warga Terdaftar',
            'email'     => 'warga_sprint1@kabita.id',
            'password'  => bcrypt('password'),
            'role'      => 'warga',
            'is_active' => true,
        ]);

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'ikon'          => '🛣️',
            'warna'         => '#0052CC',
            'slug'          => 'jalan-rusak',
            'dinas_terkait' => 'Dinas Pekerjaan Umum',
        ]);
    }

    public function test_guest_dapat_membuka_halaman_lapor_tanpa_login(): void
    {
        $response = $this->get(route('guest.laporan.create'));

        $response->assertStatus(200);
        $response->assertSee('Laporkan Masalah Wilayah');
    }

    public function test_guest_dapat_mengirim_laporan_tanpa_login_dan_melihat_konfirmasi_tiket(): void
    {
        $response = $this->post(route('guest.laporan.store'), [
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Jalan Berlubang di Soreang',
            'deskripsi'         => 'Lubang cukup dalam di tengah jalan raya dekat pasar.',
            'wilayah'           => 'Soreang',
            'alamat_detail'     => 'Depan Pasar Soreang',
            'latitude'          => -7.0225,
            'longitude'         => 107.5198,
            'tingkat_keparahan' => 'tinggi',
            'nama_pelapor'      => 'Budi Tamu',
            'kontak_pelapor'    => '081234567890',
        ]);

        $laporan = Laporan::first();
        $this->assertNotNull($laporan);
        $this->assertNull($laporan->user_id);
        $this->assertTrue($laporan->isGuestReport());
        $this->assertMatchesRegularExpression('/^KBT-\d{4}[A-Z0-9]{4}$/', $laporan->kode_tiket);
        $this->assertSame('Budi Tamu', $laporan->nama_pelapor_display);
        $this->assertSame('Depan Pasar Soreang', $laporan->alamat_detail);

        $response->assertRedirect(route('guest.laporan.konfirmasi', $laporan->kode_tiket));

        $konfirmasiResponse = $this->get(route('guest.laporan.konfirmasi', $laporan->kode_tiket));
        $konfirmasiResponse->assertStatus(200);
        $konfirmasiResponse->assertSee($laporan->kode_tiket);
        $konfirmasiResponse->assertSee('Jalan Berlubang di Soreang');
    }

    public function test_warga_store_dan_store_cepat_menghasilkan_kode_tiket_dan_alamat_detail(): void
    {
        $this->actingAs($this->warga);

        $this->post(route('warga.laporan.store'), [
            'judul'             => 'Drainase Tersumbat',
            'kategori_id'       => $this->kategori->id,
            'wilayah'           => 'Bojongsoang',
            'alamat_detail'     => 'Gg. Melati No. 5',
            'latitude'          => -6.9742,
            'longitude'         => 107.6381,
            'deskripsi'         => 'Saluran air mampet menyebabkan genangan saat hujan deras.',
            'tingkat_keparahan' => 'sedang',
        ])->assertRedirect(route('warga.laporan.index'));

        $this->post(route('warga.laporan.store-cepat'), [
            'kategori_id'   => $this->kategori->id,
            'wilayah'       => 'Dayeuhkolot',
            'alamat_detail' => 'Simpang Tiga Dayeuhkolot',
            'latitude'      => -6.9881,
            'longitude'     => 107.6285,
            'deskripsi'     => 'Lampu jalan padam total sejak kemarin malam.',
        ])->assertRedirect(route('warga.laporan.index'));

        $laporans = Laporan::all();
        $this->assertCount(2, $laporans);
        foreach ($laporans as $laporan) {
            $this->assertMatchesRegularExpression('/^KBT-\d{4}[A-Z0-9]{4}$/', $laporan->kode_tiket);
            $this->assertNotEmpty($laporan->alamat_detail);
        }
    }

    public function test_admin_dan_dinas_dapat_melihat_dan_mencari_laporan_guest_maupun_warga(): void
    {
        $guestLaporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026ABCD',
            'user_id'           => null,
            'nama_pelapor'      => 'Siti Tamu',
            'kontak_pelapor'    => '08987654321',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Trotoar Rusak',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Cileunyi',
            'deskripsi'         => 'Trotoar ambles di dekat terminal.',
            'tingkat_keparahan' => 'sedang',
            'status'            => 'pending',
        ]);

        $wargaLaporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026WXYZ',
            'user_id'           => $this->warga->id,
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Aspal Retak',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Baleendah',
            'deskripsi'         => 'Aspal retak cukup panjang.',
            'tingkat_keparahan' => 'rendah',
            'status'            => 'pending',
        ]);

        // Policy view mengizinkan dinas
        $this->assertTrue($this->dinas->can('view', $guestLaporan));

        // Pencarian berdasarkan kode_tiket
        $resSearch = $this->actingAs($this->dinas)->get(route('admin.laporan.index', ['q' => 'KBT-2026ABCD']));
        $resSearch->assertStatus(200);
        $resSearch->assertSee('KBT-2026ABCD');
        $resSearch->assertSee('Siti Tamu');
        $resSearch->assertDontSee('KBT-2026WXYZ');

        // Filter tipe pelapor tamu
        $resTamu = $this->actingAs($this->admin)->get(route('admin.laporan.index', ['tipe_pelapor' => 'tamu']));
        $resTamu->assertStatus(200);
        $resTamu->assertSee('KBT-2026ABCD');
        $resTamu->assertDontSee('KBT-2026WXYZ');

        // Detail laporan guest bisa dibuka dinas tanpa error user null
        $this->actingAs($this->dinas)
            ->get(route('admin.laporan.show', $guestLaporan))
            ->assertStatus(200)
            ->assertSee('Siti Tamu');
    }

    public function test_admin_approve_dan_reject_laporan_guest_tidak_error_notifikasi_dan_reject_wajib_alasan(): void
    {
        $guestLaporan1 = Laporan::create([
            'kode_tiket'        => 'KBT-2026GST1',
            'user_id'           => null,
            'nama_pelapor'      => 'Tamu Satu',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Tamu 1',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Laporan dari guest untuk approve.',
            'tingkat_keparahan' => 'sedang',
            'status'            => 'pending',
        ]);

        $guestLaporan2 = Laporan::create([
            'kode_tiket'        => 'KBT-2026GST2',
            'user_id'           => null,
            'nama_pelapor'      => 'Tamu Dua',
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Tamu 2',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Laporan dari guest untuk reject.',
            'tingkat_keparahan' => 'rendah',
            'status'            => 'pending',
        ]);

        $this->actingAs($this->admin);

        // Approve guest report -> sukses tanpa error Notifikasi user_id null
        $this->post(route('admin.laporan.approve', $guestLaporan1))
            ->assertRedirect(route('admin.antrian'));

        $this->assertSame('diverifikasi', $guestLaporan1->fresh()->status);
        $this->assertDatabaseCount('notifikasis', 0);

        // Reject tanpa tindak_lanjut -> gagal validasi
        $this->post(route('admin.laporan.reject', $guestLaporan2), [])
            ->assertSessionHasErrors('tindak_lanjut');

        // Reject dengan tindak_lanjut -> sukses tanpa error Notifikasi user_id null
        $this->post(route('admin.laporan.reject', $guestLaporan2), [
            'tindak_lanjut' => 'Laporan duplikat dengan tiket sebelumnya.',
        ])->assertRedirect(route('admin.antrian'));

        $guestLaporan2->refresh();
        $this->assertSame('ditolak', $guestLaporan2->status);
        $this->assertSame('Laporan duplikat dengan tiket sebelumnya.', $guestLaporan2->tindak_lanjut);
        $this->assertDatabaseCount('notifikasis', 0);

        // Reject laporan warga terdaftar -> tetap mengirim Notifikasi
        $wargaLaporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026WRG1',
            'user_id'           => $this->warga->id,
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Laporan Warga 1',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Laporan dari warga untuk reject.',
            'tingkat_keparahan' => 'rendah',
            'status'            => 'pending',
        ]);

        $this->post(route('admin.laporan.reject', $wargaLaporan), [
            'tindak_lanjut' => 'Lokasi tidak dapat ditemukan di peta.',
        ])->assertRedirect(route('admin.antrian'));

        $this->assertSame(1, Notifikasi::where('user_id', $this->warga->id)->count());
    }
}
