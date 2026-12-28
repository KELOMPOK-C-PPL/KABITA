<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\Wilayah;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MenyiapkanData;
use Tests\DuskTestCase;

/**
 * SCRUM-55 - Memfilter Laporan (peta publik, tanpa login)
 *
 * Strategi pengujian:
 *  Partisi:
 *   - tanpa filter: hanya laporan terverifikasi yang dihitung
 *   - filter wilayah
 *   - filter tingkat keparahan, lalu tombol reset
 *  Kondisi batas:
 *   - tiga laporan dibuat, satu berstatus pending dan tidak boleh tampil
 *     (jumlah yang tampil = 2, bukan 3)
 *
 * Catatan teknis: dropdown dan tombol dioperasikan lewat JavaScript karena
 * ketikan dan klik tidak diproses pada lingkungan pengujian ini.
 */
class FilterLaporanPublikTest extends DuskTestCase
{
    use MenyiapkanData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDatabaseDanAdmin();

        Wilayah::create(['nama' => 'Soreang', 'tipe' => 'Kecamatan']);
        Wilayah::create(['nama' => 'Bojongsoang', 'tipe' => 'Kecamatan']);

        $this->buatLaporan('KBT-DUSK0001', 'Jalan Soreang Dusk', 'Soreang', Laporan::STATUS_DIVERIFIKASI, 'tinggi');
        $this->buatLaporan('KBT-DUSK0002', 'Jalan Bojongsoang Dusk', 'Bojongsoang', Laporan::STATUS_DIVERIFIKASI, 'rendah');
        $this->buatLaporan('KBT-DUSK0003', 'Laporan Pending Dusk', 'Soreang', Laporan::STATUS_PENDING, 'tinggi');
    }

    private function pilihDanTerapkan(Browser $browser, string $idDropdown, string $nilai): void
    {
        $browser->script(
            "document.getElementById('" . $idDropdown . "').value='" . $nilai . "';"
            . "document.getElementById('btn-filter').click();"
        );
    }

    public function test_peta_hanya_menghitung_laporan_terverifikasi(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/peta')
                ->waitForText('2 titik laporan')
                ->assertSee('2 titik laporan')->assertDontSee('3 titik laporan');
        });
    }

    public function test_filter_wilayah(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/peta')
                ->waitForText('2 titik laporan')->assertSee('2 titik laporan');

            $this->pilihDanTerapkan($browser, 'filter-wilayah', 'Soreang');

            $browser->waitForText('1 titik laporan')->assertSee('1 titik laporan');
        });
    }

    public function test_filter_keparahan_dan_reset(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/peta')
                ->waitForText('2 titik laporan')->assertSee('2 titik laporan');

            $this->pilihDanTerapkan($browser, 'filter-keparahan', 'tinggi');
            $browser->waitForText('1 titik laporan')->assertSee('1 titik laporan');

            $browser->script("document.getElementById('btn-reset').click();");
            $browser->waitForText('2 titik laporan')->assertSee('2 titik laporan');
        });
    }

    public function test_nilai_keparahan_tidak_dikenal_diabaikan(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/peta/data?keparahan=asal-asalan')
                ->assertSee('Jalan Soreang Dusk')
                ->assertSee('Jalan Bojongsoang Dusk')
                ->assertDontSee('Laporan Pending Dusk');
        });
    }
    public function test_pesan_saat_filter_tidak_menemukan_laporan(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/peta')
                ->waitForText('2 titik laporan');

            $this->pilihDanTerapkan($browser, 'filter-wilayah', 'Bojongsoang');
            $browser->waitForText('1 titik laporan');

            $this->pilihDanTerapkan($browser, 'filter-keparahan', 'tinggi');
            $browser->waitForText('Tidak ada laporan yang cocok dengan filter');
        });
    }}
