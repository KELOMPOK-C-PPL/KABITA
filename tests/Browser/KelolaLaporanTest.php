<?php

namespace Tests\Browser;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class KelolaLaporanTest extends DuskTestCase
{
    protected Kategori $kategori;
    protected Laporan $laporan;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', ['--force' => true]);

        User::create([
            'name'      => 'Admin Dusk',
            'email'     => 'admin.dusk@kabita.test',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $warga = User::create([
            'name'      => 'Warga Dusk',
            'email'     => 'warga.dusk@kabita.test',
            'password'  => Hash::make('password'),
            'role'      => 'warga',
            'is_active' => true,
        ]);

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Jalan Dusk',
            'ikon'          => 'J',
            'warna'         => '#0052CC',
            'slug'          => 'jalan-dusk',
            'dinas_terkait' => 'Dinas Pekerjaan Umum',
        ]);

        $this->laporan = Laporan::create([
            'kode_tiket'        => 'KBT-2026DUSK',
            'user_id'           => $warga->id,
            'kategori_id'       => $this->kategori->id,
            'judul'             => 'Jalan berlubang untuk Dusk',
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => 'Soreang',
            'deskripsi'         => 'Lubang jalan membahayakan pengguna jalan.',
            'tingkat_keparahan' => 'tinggi',
            'status'            => Laporan::STATUS_PENDING,
        ]);
    }

    public function test_guest_dapat_lapor_cepat_tanpa_login_dan_mendapat_kode_tiket(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/lapor')
                ->waitForText('Laporkan Masalah Wilayah')
                ->click('label:has(input.kategori-radio)')
                ->type('judul', 'Lampu Jalan Padam Dusk')
                ->type('deskripsi', 'Lampu penerangan jalan padam total sejak kemarin malam.')
                ->select('wilayah', 'Bojongsoang')
                ->press('Kirim Laporan Sekarang')
                ->waitForText('Laporan Berhasil Dikirim')
                ->assertSee('KBT-')
                ->assertSee('Lampu Jalan Padam Dusk')
                ->assertSee('Menunggu Verifikasi')
                ->clickLink('Lacak Status Laporan')
                ->waitForText('Riwayat Perubahan Status')
                ->assertSee('Lampu Jalan Padam Dusk')
                ->assertSee('Menunggu Verifikasi');
        });

        $guestLaporan = Laporan::where('judul', 'Lampu Jalan Padam Dusk')->firstOrFail();
        $this->assertNull($guestLaporan->user_id);
        $this->assertDatabaseHas('laporan_status_logs', [
            'laporan_id'  => $guestLaporan->id,
            'status_dari' => null,
            'status_ke'   => Laporan::STATUS_PENDING,
        ]);
    }

    public function test_admin_dapat_menolak_laporan_dan_melihat_riwayatnya(): void
    {
        $laporanId = $this->laporan->id;

        $this->browse(function (Browser $browser) use ($laporanId): void {
            $browser->logout()
                ->visit('/login')
                ->type('email', 'admin.dusk@kabita.test')
                ->type('password', 'password')
                ->press('Masuk')
                ->waitForLocation('/admin')
                ->visit('/admin/semua-laporan')
                ->waitForText('Jalan berlubang untuk Dusk')
                ->click("a[href*=\"/admin/laporan/{$laporanId}\"]")
                ->waitForText('Aksi Cepat Verifikasi')
                ->press('Tolak Laporan')
                ->waitUntil("document.getElementById('quick-reject-form').classList.contains('hidden') === false")
                ->type('#quick-reject-form textarea[name="tindak_lanjut"]', 'Lokasi perlu diverifikasi ulang.')
                ->press('Konfirmasi Tolak Laporan')
                ->waitForLocation('/admin/antrian-verifikasi')
                ->visit("/admin/laporan/{$laporanId}")
                ->waitForText('Riwayat Perubahan Status')
                ->assertSee('Ditolak')
                ->assertSee('Lokasi perlu diverifikasi ulang.')
                ->assertSee('Admin Dusk');
        });

        $this->laporan->refresh();
        $this->assertSame(Laporan::STATUS_DITOLAK, $this->laporan->status);
        $this->assertDatabaseHas('laporan_status_logs', [
            'laporan_id'  => $laporanId,
            'status_dari' => Laporan::STATUS_PENDING,
            'status_ke'   => Laporan::STATUS_DITOLAK,
            'catatan'     => 'Lokasi perlu diverifikasi ulang.',
        ]);
    }

    public function test_admin_dapat_memverifikasi_laporan_dan_melihat_perubahan_status(): void
    {
        $laporanId = $this->laporan->id;

        $this->browse(function (Browser $browser) use ($laporanId): void {
            $browser->logout()
                ->visit('/login')
                ->type('email', 'admin.dusk@kabita.test')
                ->type('password', 'password')
                ->press('Masuk')
                ->waitForLocation('/admin')
                ->visit('/admin/semua-laporan')
                ->waitForText('Jalan berlubang untuk Dusk')
                ->click("a[href*=\"/admin/laporan/{$laporanId}\"]")
                ->waitForText('Aksi Cepat Verifikasi')
                ->press('Verifikasi')
                ->waitForLocation('/admin/antrian-verifikasi')
                ->visit("/admin/laporan/{$laporanId}")
                ->waitForText('Riwayat Perubahan Status')
                ->assertSee('Terverifikasi')
                ->assertSee('Admin Dusk');
        });

        $this->laporan->refresh();
        $this->assertSame(Laporan::STATUS_DIVERIFIKASI, $this->laporan->status);
        $this->assertDatabaseHas('laporan_status_logs', [
            'laporan_id'  => $laporanId,
            'status_dari' => Laporan::STATUS_PENDING,
            'status_ke'   => Laporan::STATUS_DIVERIFIKASI,
        ]);
    }

    public function test_admin_dapat_mengelola_data_wilayah(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->logout()
                ->visit('/login')
                ->type('email', 'admin.dusk@kabita.test')
                ->type('password', 'password')
                ->press('Masuk')
                ->waitForLocation('/admin')
                ->visit('/admin/wilayah')
                ->waitForText('Data Master Wilayah Administrasi')
                ->clickLink('Tambah Wilayah Baru')
                ->waitForText('Tambah Data Wilayah Baru')
                ->type('nama', 'Cikancung Dusk')
                ->select('tipe', 'Kecamatan')
                ->type('kode_pos', '40396')
                ->press('Simpan Wilayah')
                ->waitForLocation('/admin/wilayah')
                ->waitForText('Cikancung Dusk')
                ->assertSee('Cikancung Dusk')
                ->assertSee('40396');
        });

        $this->assertDatabaseHas('wilayahs', [
            'nama'     => 'Cikancung Dusk',
            'tipe'     => 'Kecamatan',
            'kode_pos' => '40396',
        ]);
    }
}
