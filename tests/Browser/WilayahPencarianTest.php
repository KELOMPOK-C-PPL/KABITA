<?php

namespace Tests\Browser;

use App\Models\Wilayah;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MenyiapkanData;
use Tests\DuskTestCase;

/**
 * SCRUM-16 - Mengelola Data Wilayah (pencarian dan filter tipe)
 *
 * Strategi pengujian:
 *  Partisi:
 *   - kata kunci cocok sebagian dengan nama wilayah
 *   - filter tipe wilayah (Desa)
 *   - kata kunci tidak cocok dengan wilayah mana pun
 *
 * Catatan teknis: form diisi dan dikirim lewat JavaScript karena ketikan
 * keyboard dan klik tombol tidak diproses pada lingkungan pengujian ini.
 */
class WilayahPencarianTest extends DuskTestCase
{
    use MenyiapkanData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDatabaseDanAdmin();

        Wilayah::create(['nama' => 'Soreang Dusk', 'tipe' => 'Kecamatan']);
        Wilayah::create(['nama' => 'Cikoneng Dusk', 'tipe' => 'Desa']);
    }

    private function cari(Browser $browser, string $kataKunci, string $tipe = ''): Browser
    {
        $this->loginSebagaiAdmin($browser)
            ->visit('/admin/wilayah')
            ->waitFor('input[name=q]')
            ->assertSee('Soreang Dusk')
            ->assertSee('Cikoneng Dusk');

        $browser->script(
            "var q=document.querySelector('input[name=q]');"
            . "var t=document.querySelector('select[name=tipe]');"
            . 'q.value=' . json_encode($kataKunci) . ';'
            . 't.value=' . json_encode($tipe) . ';'
            . 'q.form.requestSubmit();'
        );

        return $browser->waitUntil("window.location.search.includes('q=')")
            ->waitUntil("document.readyState === 'complete'");
    }

    public function test_cari_wilayah_cocok_sebagian(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, 'sore')
                ->assertSee('Soreang Dusk')
                ->assertDontSee('Cikoneng Dusk');
        });
    }

    public function test_filter_tipe_desa(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, '', 'Desa')
                ->assertSee('Cikoneng Dusk')
                ->assertDontSee('Soreang Dusk');
        });
    }

    public function test_cari_wilayah_tidak_ditemukan(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->cari($browser, 'zzzxxx')
                ->assertDontSee('Soreang Dusk')
                ->assertDontSee('Cikoneng Dusk');
        });
    }
}
