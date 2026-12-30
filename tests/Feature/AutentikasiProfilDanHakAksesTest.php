<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutentikasiProfilDanHakAksesTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected User $warga;
    protected User $wargaLain;
    protected User $dinasDlh;
    protected User $dinasDishub;
    protected Kategori $kategoriDlh;
    protected Kategori $kategoriDishub;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Satu',
            'email' => 'warga1@test.id',
            'password' => Hash::make('password123'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->wargaLain = User::create([
            'name' => 'Warga Dua',
            'email' => 'warga2@test.id',
            'password' => Hash::make('password123'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $this->dinasDlh = User::create([
            'name' => 'Petugas DLH',
            'email' => 'dlh@test.id',
            'password' => Hash::make('password123'),
            'role' => 'dinas',
            'instansi' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
            'is_active' => true,
        ]);

        $this->dinasDishub = User::create([
            'name' => 'Petugas Dishub',
            'email' => 'dishub@test.id',
            'password' => Hash::make('password123'),
            'role' => 'dinas',
            'instansi' => 'Dinas Perhubungan Kabupaten Bandung',
            'is_active' => true,
        ]);

        $this->kategoriDlh = Kategori::create([
            'nama_kategori' => 'Sampah Liar',
            'dinas_terkait' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
            'ikon' => '🗑️',
            'warna' => '#10B981',
        ]);

        $this->kategoriDishub = Kategori::create([
            'nama_kategori' => 'Lampu Lalu Lintas',
            'dinas_terkait' => 'Dinas Perhubungan Kabupaten Bandung',
            'ikon' => '🚦',
            'warna' => '#F59E0B',
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // FR-1 & FR-33: Registrasi & Validasi Input
    // ─────────────────────────────────────────────────────────────

    public function test_halaman_registrasi_dapat_diakses_guest(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_warga_baru_dapat_mendaftar_dengan_data_valid(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Budi Santoso',
            'email' => 'budi.baru@test.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email' => 'budi.baru@test.id',
            'role' => 'warga',
            'is_active' => 1,
        ]);
    }

    public function test_registrasi_gagal_jika_input_tidak_valid_atau_email_duplikat(): void
    {
        $response = $this->post(route('register'), [
            'name' => '',
            'email' => $this->warga->email,
            'password' => '123',
            'password_confirmation' => 'beda',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }

    // ─────────────────────────────────────────────────────────────
    // FR-2 & FR-3: Login & Logout
    // ─────────────────────────────────────────────────────────────

    public function test_warga_berhasil_login_dan_diarahkan_ke_halaman_laporan(): void
    {
        $response = $this->post(route('login'), [
            'email' => $this->warga->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('warga.laporan.index'));
        $this->assertAuthenticatedAs($this->warga);
    }

    public function test_admin_dan_dinas_berhasil_login_ke_dashboard_admin(): void
    {
        $this->post(route('login'), [
            'email' => $this->admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('logout'));

        $this->post(route('login'), [
            'email' => $this->dinasDlh->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $response = $this->post(route('login'), [
            'email' => $this->warga->email,
            'password' => 'salahbanget',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $this->warga->update(['is_active' => false]);

        $response = $this->post(route('login'), [
            'email' => $this->warga->email,
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_pengguna_dapat_logout(): void
    {
        $response = $this->actingAs($this->warga)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ─────────────────────────────────────────────────────────────
    // FR-4: Manajemen Profil
    // ─────────────────────────────────────────────────────────────

    public function test_guest_diarahkan_ke_login_saat_mengakses_profil(): void
    {
        $this->get(route('profil.edit'))->assertRedirect(route('login'));
    }

    public function test_pengguna_dapat_memperbarui_nama_dan_email_profil(): void
    {
        $response = $this->actingAs($this->warga)->put(route('profil.update'), [
            'name' => 'Warga Satu Updated',
            'email' => 'warga1.updated@test.id',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id' => $this->warga->id,
            'name' => 'Warga Satu Updated',
            'email' => 'warga1.updated@test.id',
        ]);
    }

    public function test_ganti_password_gagal_jika_password_lama_salah_dan_berhasil_jika_benar(): void
    {
        $fail = $this->actingAs($this->warga)->put(route('profil.update'), [
            'name' => $this->warga->name,
            'email' => $this->warga->email,
            'current_password' => 'password_salah',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);
        $fail->assertSessionHasErrors('current_password');

        $success = $this->actingAs($this->warga)->put(route('profil.update'), [
            'name' => $this->warga->name,
            'email' => $this->warga->email,
            'current_password' => 'password123',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);
        $success->assertSessionHas('success');

        $this->warga->refresh();
        $this->assertTrue(Hash::check('passwordbaru123', $this->warga->password));
    }

    // ─────────────────────────────────────────────────────────────
    // FR-28: RoleMiddleware, Data Master Admin-Only, Dinas, & Policy
    // ─────────────────────────────────────────────────────────────

    public function test_warga_ditolak_mengakses_halaman_admin(): void
    {
        $this->actingAs($this->warga)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_akun_yang_dinonaktifkan_saat_sudah_login_dikeluarkan_oleh_role_middleware(): void
    {
        $this->warga->update(['is_active' => false]);

        $this->actingAs($this->warga)
            ->get(route('warga.laporan.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_dinas_tidak_dapat_mengakses_route_data_master_sedangkan_admin_bisa(): void
    {
        $adminRoutes = [
            route('admin.users.index'),
            route('admin.kategori.index'),
            route('admin.transportasi.index'),
            route('admin.wilayah.index'),
        ];

        foreach ($adminRoutes as $url) {
            $this->actingAs($this->dinasDlh)->get($url)->assertForbidden();
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_dinas_hanya_dapat_melihat_dan_memproses_laporan_sesuai_instansinya(): void
    {
        $laporanDlh = Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategoriDlh->id,
            'judul' => 'Sampah Menumpuk di Jalan',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'wilayah' => 'Coblong',
            'deskripsi' => 'Sampah menumpuk sudah tiga hari tidak diangkut.',
            'tingkat_keparahan' => 'sedang',
            'status' => 'pending',
        ]);

        $laporanDishub = Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategoriDishub->id,
            'judul' => 'Lampu Merah Mati',
            'latitude' => -6.9200,
            'longitude' => 107.6200,
            'wilayah' => 'Lengkong',
            'deskripsi' => 'Lampu lalu lintas di perempatan mati total.',
            'tingkat_keparahan' => 'tinggi',
            'status' => 'pending',
        ]);

        // DLH tidak boleh melihat atau memproses laporan milik Dishub
        $this->actingAs($this->dinasDlh)
            ->get(route('admin.laporan.show', $laporanDishub))
            ->assertForbidden();

        $this->actingAs($this->dinasDlh)
            ->post(route('admin.laporan.approve', $laporanDishub))
            ->assertForbidden();

        // DLH boleh melihat dan memverifikasi laporan milik DLH sendiri
        $this->actingAs($this->dinasDlh)
            ->get(route('admin.laporan.show', $laporanDlh))
            ->assertOk();

        $this->actingAs($this->dinasDlh)
            ->post(route('admin.laporan.approve', $laporanDlh))
            ->assertRedirect(route('admin.antrian'));

        $this->assertDatabaseHas('laporans', [
            'id' => $laporanDlh->id,
            'status' => 'diverifikasi',
        ]);
    }

    public function test_dinas_tanpa_instansi_ditolak_saat_memproses_laporan(): void
    {
        $dinasTanpaInstansi = User::create([
            'name' => 'Dinas Kosong',
            'email' => 'dinaskosong@test.id',
            'password' => Hash::make('password123'),
            'role' => 'dinas',
            'instansi' => null,
            'is_active' => true,
        ]);

        $laporan = Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategoriDlh->id,
            'judul' => 'Laporan Uji',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'wilayah' => 'Coblong',
            'deskripsi' => 'Deskripsi uji coba laporan untuk dinas.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);

        $this->actingAs($dinasTanpaInstansi)
            ->post(route('admin.laporan.approve', $laporan))
            ->assertForbidden();
    }

    public function test_warga_tidak_dapat_melihat_mengedit_atau_menghapus_laporan_warga_lain(): void
    {
        $laporanMilikWargaSatu = Laporan::create([
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategoriDlh->id,
            'judul' => 'Laporan Warga Satu',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
            'wilayah' => 'Coblong',
            'deskripsi' => 'Deskripsi laporan milik warga satu.',
            'tingkat_keparahan' => 'rendah',
            'status' => 'pending',
        ]);

        $this->actingAs($this->wargaLain)
            ->get(route('warga.laporan.show', $laporanMilikWargaSatu))
            ->assertForbidden();

        $this->actingAs($this->wargaLain)
            ->get(route('warga.laporan.edit', $laporanMilikWargaSatu))
            ->assertForbidden();

        $this->actingAs($this->wargaLain)
            ->delete(route('warga.laporan.destroy', $laporanMilikWargaSatu))
            ->assertForbidden();
    }

    public function test_dropdown_profil_dashboard_untuk_dinas_mengarah_ke_dashboard_admin_bukan_laporan_warga(): void
    {
        $response = $this->actingAs($this->dinasDlh)->get(route('profil.edit'));

        $response->assertOk();
        $response->assertSee('Dashboard Dinas');
        $response->assertDontSee(route('warga.laporan.index'));
    }

    public function test_gagal_ganti_password_profil_tidak_mengembalikan_input_password_ke_session(): void
    {
        $response = $this->actingAs($this->warga)->put(route('profil.update'), [
            'name' => 'Warga Satu Baru',
            'email' => $this->warga->email,
            'current_password' => 'password_salah',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertEquals('Warga Satu Baru', session('_old_input.name'));
        $this->assertNull(session('_old_input.current_password'));
        $this->assertNull(session('_old_input.password'));
    }

    public function test_akses_ditolak_menampilkan_notifikasi_error_bukan_halaman_403_polos(): void
    {
        $response = $this->actingAs($this->warga)->get(route('admin.dashboard'));

        $response->assertForbidden();
        $response->assertSee('Akses Ditolak');
        $response->assertSee('Akses tidak diizinkan.');
        $response->assertSee('Kembali ke Laporan Saya');
        $response->assertDontSee('403');
    }
}
