<?php

namespace Tests\Browser;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LaporanCepatTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected Kategori $kategori;
    protected User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Jalan Rusak / Berlubang',
            'ikon' => '🕳️',
            'warna' => '#EF4444',
            'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
        ]);

        $this->warga = User::create([
            'name' => 'Warga Penguji',
            'email' => 'warga.dusk@kabita.id',
            'password' => bcrypt('password123'),
            'role' => 'warga',
            'is_active' => true,
        ]);
    }

    /**
     * SCRUM: Fitur Laporan Cepat Tanpa Login (Guest)
     */
    public function test_guest_dapat_mengirim_laporan_cepat_tanpa_login(): void
    {
        $kategoriId = $this->kategori->id;

        $this->browse(function (Browser $browser) use ($kategoriId) {
            $browser->visit('/lapor')
                ->waitForText('Laporkan Masalah Wilayah')
                ->script("document.querySelector('input[name=\"kategori_id\"][value=\"{$kategoriId}\"]').click();");

            $browser->type('judul', 'Jalan Berlubang Parah di Soreang')
                ->type('deskripsi', 'Lubang besar di tengah jalan raya dekat kantor pemkab sangat membahayakan pengendara.')
                ->select('wilayah', 'Soreang')
                ->type('alamat_detail', 'Depan Gerbang Komplek Pemkab Bandung')
                ->type('nama_pelapor', 'Budi Santoso')
                ->type('kontak_pelapor', '081234567890')
                ->press('Kirim Laporan Sekarang')
                ->waitForText('Laporan Berhasil Dikirim', 10)
                ->assertSee('KBT-')
                ->assertSee('Jalan Berlubang Parah di Soreang')
                ->assertSee('Kec. Soreang');
        });

        $laporan = Laporan::first();
        $this->assertNotNull($laporan);
        $this->assertSame('Soreang', $laporan->wilayah);
        $this->assertSame('pending', $laporan->status);
    }

    /**
     * SCRUM: Fitur Laporan Cepat 1 Menit (Warga Login)
     */
    public function test_warga_login_dapat_mengirim_laporan_cepat_satu_menit(): void
    {
        $kategoriId = $this->kategori->id;

        $this->browse(function (Browser $browser) use ($kategoriId) {
            $browser->visit('/login')
                ->type('email', 'warga.dusk@kabita.id')
                ->type('password', 'password123')
                ->press('Masuk')
                ->waitForLocation('/warga/laporan')
                ->visit('/warga/laporan/cepat')
                ->waitForText('Kirim Laporan Cepat')
                ->click("#btn-kat-{$kategoriId}")
                ->waitForText('Dinas Pekerjaan Umum', 5)
                ->select('wilayah', 'Dayeuhkolot')
                ->type('deskripsi', 'Aspal amblas dan berlubang di Jalan Raya Dayeuhkolot dekat jembatan.')
                ->press('Kirim Laporan Cepat Sekarang')
                ->waitForLocation('/warga/laporan', 10)
                ->assertSee('Laporan Cepat Anda berhasil dikirim')
                ->assertSee('Jalan Rusak / Berlubang di Dayeuhkolot');
        });

        $laporan = Laporan::first();
        $this->assertNotNull($laporan);
        $this->assertSame($this->warga->id, $laporan->user_id);
        $this->assertSame('Dayeuhkolot', $laporan->wilayah);
    }
}
