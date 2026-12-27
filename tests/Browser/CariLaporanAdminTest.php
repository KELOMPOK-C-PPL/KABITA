<?php

namespace Tests\Browser;

use App\Models\Laporan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MenyiapkanData;
use Tests\DuskTestCase;

/**
 * SCRUM-3 - Mencari Laporan (admin, halaman Semua Laporan)
 *
 * Strategi pengujian:
 *  Partisi:
 *   - kata kunci cocok dengan judul laporan
 *   - kata kunci berupa kode tiket
 *   - kata kunci tidak cocok dengan laporan mana pun
 *  Kondisi batas:
 *   - kode tiket dicari persis, hanya satu laporan yang tampil
 *
 * Catatan teknis: kolom cari diisi dan form dikirim lewat JavaScript karena
 * ketikan dan klik tidak diproses pada lingkungan pengujian ini.
 */
class CariLaporanAdminTest extends DuskTestCase
{
    use MenyiapkanData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDatabaseDanAdmin();

        $this->buatLaporan('KBT-CARI0001', 'Lampu Padam Dusk', 'Soreang', Laporan::STATUS_PENDING);
        $this->buatLaporan('KBT-CARI0002', 'Got Tersumbat Dusk', 'Bojongsoang', Laporan::STATUS_PENDING);
    }

    private function cari(Browser $browser, string $kataKunci): Browser
    {
        $this->loginSebagaiAdmin($browser)
            ->visit('/admin/semua-laporan')
            ->waitForText('Daftar Laporan Masuk')
            ->waitFor('input[name=q]');

        $browser->script(
            "var e=document.querySelector('input[name=q]');"
            . 'e.value=' . json_encode($kataKunci) . ';'
            . 'e.form.requestSubmit();'
        );

        return $browser->waitUntil("window.location.search.includes('q=')")
            ->waitUntil("document.readyState === 'complete'");
    }

    public function test_cari_berdasarkan_judul(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, 'Lampu')
                ->assertSee('Lampu Padam Dusk')
                ->assertDontSee('Got Tersumbat Dusk');
        });
    }

    public function test_cari_berdasarkan_kode_tiket(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, 'KBT-CARI0002')
                ->assertSee('Got Tersumbat Dusk')
                ->assertDontSee('Lampu Padam Dusk');
        });
    }

    public function test_cari_tidak_ditemukan(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, 'zzzxxx')
                ->assertDontSee('Lampu Padam Dusk')
                ->assertDontSee('Got Tersumbat Dusk');
        });
    }

    public function test_placeholder_menyebut_semua_kolom_pencarian(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginSebagaiAdmin($browser)
                ->visit('/admin/semua-laporan')
                ->waitFor('input[name=q]')
                ->assertAttribute('input[name=q]', 'placeholder', 'Kode tiket, judul, deskripsi, wilayah, pelapor...');
        });
    }

    public function test_menampilkan_jumlah_hasil_pencarian(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, 'Lampu')
                ->assertSee('1 laporan ditemukan');
        });
    }

    public function test_jumlah_hasil_nol_jika_tidak_ditemukan(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, 'zzzxxx')
                ->assertSee('0 laporan ditemukan');
        });
    }}
