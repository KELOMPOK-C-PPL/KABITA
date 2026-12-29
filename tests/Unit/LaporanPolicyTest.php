<?php

namespace Tests\Unit;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use App\Policies\LaporanPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_view_mengizinkan_pemilik_admin_dan_dinas_sesuai_instansi(): void
    {
        $policy = new LaporanPolicy();

        $warga = User::create([
            'name' => 'Warga', 'email' => 'w@kabita.test', 'password' => bcrypt('password'),
            'role' => 'warga', 'is_active' => true,
        ]);
        $wargaLain = User::create([
            'name' => 'Warga Lain', 'email' => 'wl@kabita.test', 'password' => bcrypt('password'),
            'role' => 'warga', 'is_active' => true,
        ]);
        $admin = User::create([
            'name' => 'Admin', 'email' => 'a@kabita.test', 'password' => bcrypt('password'),
            'role' => 'admin', 'is_active' => true,
        ]);
        $dinasPu = User::create([
            'name' => 'Dinas PU', 'email' => 'pu@kabita.test', 'password' => bcrypt('password'),
            'role' => 'dinas', 'instansi' => 'Dinas Pekerjaan Umum', 'is_active' => true,
        ]);
        $dinasLhk = User::create([
            'name' => 'Dinas LH', 'email' => 'lh@kabita.test', 'password' => bcrypt('password'),
            'role' => 'dinas', 'instansi' => 'Dinas Lingkungan Hidup', 'is_active' => true,
        ]);

        $kategoriPu = Kategori::create([
            'nama_kategori' => 'Jalan', 'ikon' => '🛣️', 'warna' => '#0052CC',
            'slug' => 'jalan', 'dinas_terkait' => 'Dinas Pekerjaan Umum',
        ]);

        $laporan = Laporan::create([
            'user_id' => $warga->id, 'kategori_id' => $kategoriPu->id, 'judul' => 'Jalan Rusak',
            'latitude' => -6.9175, 'longitude' => 107.6191, 'wilayah' => 'Soreang',
            'deskripsi' => 'Jalan rusak parah.', 'tingkat_keparahan' => 'tinggi', 'status' => 'pending',
        ]);

        $this->assertTrue($policy->view($warga, $laporan));
        $this->assertFalse($policy->view($wargaLain, $laporan));
        $this->assertTrue($policy->view($admin, $laporan));
        $this->assertTrue($policy->view($dinasPu, $laporan));
        $this->assertFalse($policy->view($dinasLhk, $laporan));
    }

    public function test_policy_update_dan_delete_hanya_saat_pending(): void
    {
        $policy = new LaporanPolicy();
        $warga = User::create([
            'name' => 'Warga', 'email' => 'w2@kabita.test', 'password' => bcrypt('password'),
            'role' => 'warga', 'is_active' => true,
        ]);

        $pending = new Laporan(['user_id' => $warga->id, 'status' => 'pending']);
        $verified = new Laporan(['user_id' => $warga->id, 'status' => 'diverifikasi']);

        $this->assertTrue($policy->update($warga, $pending));
        $this->assertTrue($policy->delete($warga, $pending));
        $this->assertFalse($policy->update($warga, $verified));
        $this->assertFalse($policy->delete($warga, $verified));
    }
}
