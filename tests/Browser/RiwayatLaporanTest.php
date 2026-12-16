<?php

namespace Tests\Browser;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RiwayatLaporanTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected User $warga;
    protected User $wargaLain;
    protected Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warga = User::create([
            'name' => 'Warga Riwayat',
            'email' => 'warga.riwayat@kabita.id',
            'password' => bcrypt('password123'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->wargaLain = User::create([
            'name' => 'Warga Lain',
            'email' => 'warga.lain@kabita.id',
            'password' => bcrypt('password123'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Sampah Liar',
            'ikon' => '🗑️',
            'warna' => '#F59E0B',
            'dinas_terkait' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
        ]);

        // Laporan milik warga yang login dengan status berbeda
        Laporan::create([
            'kode_tiket' => 'KBT-2026AAA1',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Tumpukan Sampah di Pasar Soreang',
            'latitude' => -7.0252,
            'longitude' => 107.5197,
            'wilayah' => 'Soreang',
            'deskripsi' => 'Sampah menumpuk di pinggir jalan pasar soreang belum diangkut.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'pending',
        ]);

        Laporan::create([
            'kode_tiket' => 'KBT-2026BBB2',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Pembersihan Drainase Baleendah',
            'latitude' => -6.9984,
            'longitude' => 107.6253,
            'wilayah' => 'Baleendah',
            'deskripsi' => 'Saluran air tersumbat sampah plastik dan lumpur.',
            'tingkat_keparahan' => 'tinggi',
            'status' => 'diproses',
            'tindak_lanjut' => 'Petugas kebersihan sedang menuju lokasi.',
        ]);

        Laporan::create([
            'kode_tiket' => 'KBT-2026CCC3',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Pengangkutan Sampah Cileunyi',
            'latitude' => -6.9421,
            'longitude' => 107.7465,
            'wilayah' => 'Cileunyi',
            'deskripsi' => 'Tumpukan sampah liar di bahu jalan Cileunyi.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'selesai',
            'tindak_lanjut' => 'Sampah sudah dibersihkan seluruhnya.',
        ]);

        // Laporan milik warga lain (tidak boleh muncul di riwayat warga yang login)
        Laporan::create([
            'kode_tiket' => 'KBT-2026XXX9',
            'user_id' => $this->wargaLain->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Laporan Rahasia Warga Lain',
            'latitude' => -7.0982,
            'longitude' => 107.4589,
            'wilayah' => 'Ciwidey',
            'deskripsi' => 'Laporan ini milik pengguna lain dan tidak boleh tampil.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);
    }

    /**
     * SCRUM: Melihat Riwayat Laporan, Filter Status, dan Detail Laporan
     */
    public function test_warga_dapat_melihat_riwayat_filter_status_dan_detail_laporan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'warga.riwayat@kabita.id')
                ->type('password', 'password123')
                ->press('Masuk')
                ->waitForLocation('/warga/laporan', 10)
                ->assertSee('Riwayat Laporan Saya')
                ->assertSee('Total Laporan')
                // Pastikan semua laporan milik user tampil
                ->assertSee('Tumpukan Sampah di Pasar Soreang')
                ->assertSee('KBT-2026AAA1')
                ->assertSee('Pembersihan Drainase Baleendah')
                ->assertSee('KBT-2026BBB2')
                ->assertSee('Pengangkutan Sampah Cileunyi')
                ->assertSee('KBT-2026CCC3')
                // Pastikan laporan milik user lain TIDAK tampil
                ->assertDontSee('Laporan Rahasia Warga Lain')
                ->assertDontSee('KBT-2026XXX9')
                // Uji Filter Tab "Menunggu" (pending)
                ->clickLink('Menunggu')
                ->waitUntil("window.location.search.includes('status=pending')", 5)
                ->assertQueryStringHas('status', 'pending')
                ->assertSee('Tumpukan Sampah di Pasar Soreang')
                ->assertDontSee('Pembersihan Drainase Baleendah')
                ->assertDontSee('Pengangkutan Sampah Cileunyi')
                // Uji Filter Tab "Selesai"
                ->clickLink('Selesai')
                ->waitUntil("window.location.search.includes('status=selesai')", 5)
                ->assertQueryStringHas('status', 'selesai')
                ->assertSee('Pengangkutan Sampah Cileunyi')
                ->assertDontSee('Tumpukan Sampah di Pasar Soreang')
                // Kembali ke tab "Semua" dan buka Detail laporan pertama
                ->clickLink('Semua')
                ->waitForText('Tumpukan Sampah di Pasar Soreang')
                ->clickLink('Detail')
                ->waitForText('Detail Laporan', 10)
                ->assertSee('Sampah menumpuk di pinggir jalan pasar soreang belum diangkut.');
        });
    }
}
