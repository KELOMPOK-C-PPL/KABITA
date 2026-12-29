<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * SCRUM-37/38: Pembatasan laporan per instansi dinas melalui scope model
 */
class LaporanScopeInstansiTest extends TestCase
{
    use DatabaseMigrations;

    private User $admin;
    private User $dinasDlh;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Scope',
            'email' => 'admin_scope@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->dinasDlh = User::create([
            'name' => 'Petugas DLH Scope',
            'email' => 'dlh_scope@kabita.id',
            'password' => bcrypt('password'),
            'role' => 'dinas',
            'instansi' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
            'is_active' => true,
        ]);

        $sampah = Kategori::create([
            'nama_kategori' => 'Sampah Liar',
            'dinas_terkait' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
            'ikon' => '🗑️',
            'warna' => '#F59E0B',
        ]);

        $jalan = Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
            'ikon' => '🕳️',
            'warna' => '#EF4444',
        ]);

        foreach ([[$sampah, 'Sampah Pasar'], [$jalan, 'Jalan Berlubang']] as [$kategori, $judul]) {
            Laporan::create([
                'user_id' => $this->admin->id,
                'kategori_id' => $kategori->id,
                'judul' => $judul,
                'latitude' => -6.99,
                'longitude' => 107.63,
                'wilayah' => 'Dayeuhkolot',
                'deskripsi' => 'Deskripsi uji.',
                'tingkat_keparahan' => 'sedang',
                'status' => 'diverifikasi',
            ]);
        }
    }

    public function test_dinas_hanya_mendapat_laporan_instansinya(): void
    {
        $hasil = Laporan::untukInstansi($this->dinasDlh)->pluck('judul')->all();

        $this->assertSame(['Sampah Pasar'], $hasil);
    }

    public function test_admin_mendapat_seluruh_laporan(): void
    {
        $this->assertCount(2, Laporan::untukInstansi($this->admin)->get());
    }

    public function test_tanpa_pengguna_tidak_ada_pembatasan(): void
    {
        $this->assertCount(2, Laporan::untukInstansi(null)->get());
    }
}
