<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\MenyiapkanData;
use Tests\DuskTestCase;

/**
 * SCRUM-54 - Mengelola Data Pengguna
 *
 * Strategi pengujian:
 *  Partisi:
 *   - filter role "Petugas Dinas" hanya menampilkan role tersebut
 *   - edit akun sendiri: ubah role (ditolak), nonaktifkan (ditolak), ubah nama (diterima)
 *   - edit akun orang lain: ubah role (diterima)
 *  Kondisi batas:
 *   - akun sendiri dengan role dan status tidak berubah tetap boleh disimpan
 *
 * Catatan teknis: form diisi dan dikirim lewat JavaScript karena ketikan
 * keyboard dan klik tombol tidak diproses pada lingkungan pengujian ini.
 */
class KelolaPenggunaTest extends DuskTestCase
{
    use MenyiapkanData;

    private const PESAN_TOLAK  = 'Tidak dapat mengubah role atau menonaktifkan akun sendiri.';
    private const PESAN_SUKSES = 'Pengguna berhasil diperbarui.';

    protected User $petugas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDatabaseDanAdmin();

        $this->petugas = User::create([
            'name' => 'Petugas Dusk', 'email' => 'dinas.dusk@kabita.test',
            'password' => Hash::make('password'), 'role' => 'dinas', 'is_active' => true,
        ]);
        User::create([
            'name' => 'Warga Filter Dusk', 'email' => 'warga.filter@kabita.test',
            'password' => Hash::make('password'), 'role' => 'warga', 'is_active' => true,
        ]);
    }

    private function bukaEdit(Browser $browser, User $user): Browser
    {
        return $this->loginSebagaiAdmin($browser)
            ->visit('/admin/users/' . $user->id . '/edit')
            ->waitFor('select[name=role]');
    }

    public function test_filter_role_petugas_dinas(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginSebagaiAdmin($browser)
                ->visit('/admin/users')
                ->waitFor('select[name=role]')
                ->assertSee('Warga Filter Dusk');

            $browser->script("var s=document.querySelector('select[name=role]');s.value='dinas';s.form.requestSubmit();");

            $browser->waitUntil("window.location.search.includes('role=dinas')")
                ->waitUntil("document.readyState === 'complete'")
                ->assertSee('Petugas Dusk')
                ->assertDontSee('Warga Filter Dusk');
        });
    }

    public function test_admin_tidak_dapat_mengubah_role_akun_sendiri(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaEdit($browser, $this->admin);
            $browser->script("var s=document.querySelector('select[name=role]');s.value='warga';s.form.requestSubmit();");
            $browser->waitForText(self::PESAN_TOLAK);
        });

        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'role' => 'admin']);
    }

    public function test_admin_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaEdit($browser, $this->admin);
            $browser->script("var c=document.querySelector('input[name=is_active]');c.checked=false;c.form.requestSubmit();");
            $browser->waitForText(self::PESAN_TOLAK);
        });

        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'is_active' => 1]);
    }

    public function test_admin_dapat_mengubah_nama_akun_sendiri(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaEdit($browser, $this->admin);
            $browser->script("var n=document.querySelector('input[name=name]');n.value='Admin Data Diubah';n.form.requestSubmit();");
            $browser->waitForText(self::PESAN_SUKSES);
        });

        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'name' => 'Admin Data Diubah', 'role' => 'admin']);
    }

    public function test_admin_dapat_mengubah_role_pengguna_lain(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->bukaEdit($browser, $this->petugas);
            $browser->script("var s=document.querySelector('select[name=role]');s.value='warga';s.form.requestSubmit();");
            $browser->waitForText(self::PESAN_SUKSES);
        });

        $this->assertDatabaseHas('users', ['id' => $this->petugas->id, 'role' => 'warga']);
    }
}
