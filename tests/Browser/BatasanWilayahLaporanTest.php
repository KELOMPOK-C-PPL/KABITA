<?php

namespace Tests\Browser;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BatasanWilayahLaporanTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected Kategori $kategori;
    protected User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Banjir & Genangan Air',
            'ikon' => '🌊',
            'warna' => '#3B82F6',
            'dinas_terkait' => 'Badan Penanggulangan Bencana Daerah (BPBD)',
        ]);

        $this->warga = User::create([
            'name' => 'Warga Penguji Wilayah',
            'email' => 'warga.wilayah@kabita.id',
            'password' => bcrypt('password123'),
            'role' => 'warga',
            'is_active' => true,
        ]);
    }

    /**
     * SCRUM: Membatasi Wilayah Laporan - Klik di luar Kabupaten Bandung pada Peta Utama ditolak
     */
    public function test_peta_utama_menolak_klik_di_luar_kabupaten_bandung(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/peta')
                ->waitFor('#map')
                // Tunggu hingga GeoJSON batas Kabupaten Bandung selesai dimuat (_bandungCoords terisi)
                ->waitUntil('typeof _bandungCoords !== "undefined" && _bandungCoords !== null', 10)
                // Simulasikan klik pada Alun-Alun Kota Bandung (-6.9218, 107.6069) yang berada di luar Kab. Bandung
                ->script("map.fire('click', { latlng: L.latLng(-6.9218, 107.6069) });");

            $browser->waitForText('Di Luar Kabupaten Bandung', 5)
                ->assertSee('Khusus Wilayah Kabupaten Bandung')
                ->assertDontSee('Laporkan Masalah di Titik Ini');
        });
    }

    /**
     * SCRUM: Membatasi Wilayah Laporan - Klik di dalam Kabupaten Bandung pada Peta Utama diizinkan
     */
    public function test_peta_utama_mengizinkan_klik_di_dalam_kabupaten_bandung(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/peta')
                ->waitFor('#map')
                ->waitUntil('typeof _bandungCoords !== "undefined" && _bandungCoords !== null', 10)
                // Simulasikan klik pada wilayah Soreang (-7.0252, 107.5197) di dalam Kab. Bandung
                ->script("map.fire('click', { latlng: L.latLng(-7.0252, 107.5197) });");

            $browser->waitForText('Laporkan Masalah di Titik Ini', 5)
                ->assertDontSee('Di Luar Kabupaten Bandung');
        });
    }

    /**
     * SCRUM: Membatasi Wilayah Laporan - Validasi backend menolak koordinat di luar Kabupaten Bandung pada Form Guest
     */
    public function test_form_guest_menolak_submit_koordinat_di_luar_kabupaten_bandung(): void
    {
        $kategoriId = $this->kategori->id;

        $this->browse(function (Browser $browser) use ($kategoriId) {
            $browser->visit('/lapor')
                ->waitForText('Laporkan Masalah Wilayah')
                ->script("document.querySelector('input[name=\"kategori_id\"][value=\"{$kategoriId}\"]').click();");

            // Paksa koordinat ke Kota Bandung (-6.9175, 107.6191) untuk menguji validasi server-side
            $browser->script("
                document.getElementById('lat-input').value = '-6.917500';
                document.getElementById('lng-input').value = '107.619100';
            ");

            $browser->type('deskripsi', 'Genangan air di luar wilayah Kabupaten Bandung untuk uji validasi.')
                ->select('wilayah', 'Soreang')
                ->press('Kirim Laporan Sekarang')
                ->waitForText('Titik lokasi berada di luar wilayah Kabupaten Bandung', 10)
                ->assertPathIs('/lapor');
        });
    }

    /**
     * SCRUM: Membatasi Wilayah Laporan - Validasi backend menolak koordinat di luar Kabupaten Bandung pada Laporan Cepat Warga
     */
    public function test_form_warga_cepat_menolak_koordinat_di_luar_kabupaten_bandung(): void
    {
        $kategoriId = $this->kategori->id;

        $this->browse(function (Browser $browser) use ($kategoriId) {
            $browser->visit('/login')
                ->type('email', 'warga.wilayah@kabita.id')
                ->type('password', 'password123')
                ->press('Masuk')
                ->waitForLocation('/warga/laporan')
                ->visit('/warga/laporan/cepat')
                ->waitForText('Kirim Laporan Cepat')
                ->click("#btn-kat-{$kategoriId}")
                ->select('wilayah', 'Baleendah')
                ->type('deskripsi', 'Uji coba kirim laporan dengan koordinat di Kota Cimahi.');

            // Paksa koordinat ke Kota Cimahi (-6.8722, 107.5422)
            $browser->script("
                document.getElementById('lat-input').value = '-6.872200';
                document.getElementById('lng-input').value = '107.542200';
            ");

            $browser->press('Kirim Laporan Cepat Sekarang')
                ->waitForText('Titik lokasi berada di luar wilayah Kabupaten Bandung', 10)
                ->assertPathIs('/warga/laporan/cepat');
        });
    }
}
