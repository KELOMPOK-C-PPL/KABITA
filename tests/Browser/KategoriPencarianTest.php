<?php

namespace Tests\Browser;

use App\Models\Kategori;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MenyiapkanData;
use Tests\DuskTestCase;

/**
 * SCRUM-34 - Mengelola Kategori Masalah (pencarian kategori)
 *
 * Strategi pengujian:
 *  Partisi:
 *   - kata kunci cocok sebagian dengan nama kategori
 *   - kata kunci tidak cocok dengan kategori mana pun
 *   - kolom pencarian dikosongkan (semua kategori tampil)
 *  Kondisi batas:
 *   - huruf besar/kecil dan spasi di awal/akhir kata kunci
 *
 * Catatan teknis: kolom cari diisi dan form dikirim lewat JavaScript
 * karena ketikan keyboard dan klik tombol tidak diproses di halaman ini
 * pada lingkungan pengujian (ChromeDriver headless).
 */
class KategoriPencarianTest extends DuskTestCase
{
    use MenyiapkanData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDatabaseDanAdmin();

        Kategori::create(['nama_kategori' => 'Banjir Dusk', 'slug' => 'banjir-dusk', 'ikon' => 'B', 'warna' => '#0052CC', 'dinas_terkait' => 'Dinas Pekerjaan Umum']);
        Kategori::create(['nama_kategori' => 'Jalan Rusak Dusk', 'slug' => 'jalan-rusak-dusk', 'ikon' => 'J', 'warna' => '#EF4444', 'dinas_terkait' => 'Dinas Pekerjaan Umum']);
    }

    private function kirimPencarian(Browser $browser, string $kataKunci): void
    {
        $browser->script(
            "var e=document.querySelector('input[name=q]');"
            . 'e.value=' . json_encode($kataKunci) . ';'
            . 'e.form.requestSubmit();'
        );
    }

    private function bukaHalamanKategori(Browser $browser): Browser
    {
        return $this->loginSebagaiAdmin($browser)
            ->visit('/admin/kategori')
            ->waitForText('Daftar Kategori');
    }

    public function test_cari_kategori_cocok_sebagian(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaHalamanKategori($browser);
            $this->kirimPencarian($browser, 'banj');
            $browser->waitUntil("window.location.search.includes('q=')")
                ->waitForText('Daftar Kategori')
                ->assertSee('Banjir Dusk')
                ->assertDontSee('Jalan Rusak Dusk');
        });
    }

    public function test_cari_kategori_tidak_ditemukan(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaHalamanKategori($browser);
            $this->kirimPencarian($browser, 'zzzxxx');
            $browser->waitUntil("window.location.search.includes('q=')")
                ->waitForText('Daftar Kategori')
                ->assertDontSee('Banjir Dusk')
                ->assertDontSee('Jalan Rusak Dusk');
        });
    }

    public function test_kata_kunci_kosong_menampilkan_semua_kategori(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaHalamanKategori($browser);
            $this->kirimPencarian($browser, 'banj');
            $browser->waitUntil("window.location.search.includes('q=banj')")
                ->waitForText('Daftar Kategori');

            $this->kirimPencarian($browser, '');
            $browser->waitUntil("window.location.search === '?q='")
                ->waitForText('Daftar Kategori')
                ->assertSee('Banjir Dusk')
                ->assertSee('Jalan Rusak Dusk');
        });
    }

    public function test_batas_huruf_besar_dan_spasi_pada_kata_kunci(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaHalamanKategori($browser);
            $this->kirimPencarian($browser, '  BANJIR  ');
            $browser->waitUntil("window.location.search.includes('q=')")
                ->waitForText('Daftar Kategori')
                ->assertSee('Banjir Dusk')
                ->assertDontSee('Jalan Rusak Dusk');
        });
    }
}
