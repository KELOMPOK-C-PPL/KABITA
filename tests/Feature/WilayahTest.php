<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class WilayahTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'      => 'Admin Wilayah',
            'email'     => 'admin_wilayah@kabita.test',
            'password'  => bcrypt('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->warga = User::create([
            'name'      => 'Warga Biasa',
            'email'     => 'warga_wilayah@kabita.test',
            'password'  => bcrypt('password'),
            'role'      => 'warga',
            'is_active' => true,
        ]);
    }

    public function test_non_admin_tidak_dapat_mengakses_kelola_wilayah(): void
    {
        $this->get(route('admin.wilayah.index'))->assertRedirect(route('login'));

        $this->actingAs($this->warga)
            ->get(route('admin.wilayah.index'))
            ->assertStatus(403);
    }

    public function test_admin_dapat_melihat_dan_memfilter_daftar_wilayah(): void
    {
        Wilayah::create(['nama' => 'Soreang', 'tipe' => 'Kecamatan', 'kode_pos' => '40911']);
        Wilayah::create(['nama' => 'Cileunyi Kulon', 'tipe' => 'Desa', 'kode_pos' => '40622']);

        $this->actingAs($this->admin)
            ->get(route('admin.wilayah.index', ['q' => 'Soreang']))
            ->assertOk()
            ->assertSee('Soreang')
            ->assertDontSee('Cileunyi Kulon');

        $this->actingAs($this->admin)
            ->get(route('admin.wilayah.index', ['tipe' => 'Desa']))
            ->assertOk()
            ->assertSee('Cileunyi Kulon')
            ->assertDontSee('Soreang');
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_wilayah_serta_terintegrasi_ke_form_laporan(): void
    {
        $this->actingAs($this->admin);

        // Tambah wilayah
        $this->post(route('admin.wilayah.store'), [
            'nama'      => 'Pangalengan',
            'tipe'      => 'Kecamatan',
            'kode_pos'  => '40378',
            'deskripsi' => 'Kecamatan bagian selatan Kabupaten Bandung.',
        ])->assertRedirect(route('admin.wilayah.index'));

        $wilayah = Wilayah::where('nama', 'Pangalengan')->firstOrFail();

        // Validasi nama unik & tipe valid
        $this->post(route('admin.wilayah.store'), [
            'nama' => 'Pangalengan',
            'tipe' => 'TipeInvalid',
        ])->assertSessionHasErrors(['nama', 'tipe']);

        // Wilayah baru muncul di form Lapor Cepat publik (/lapor)
        $this->get(route('guest.laporan.create'))
            ->assertOk()
            ->assertSee('Pangalengan');

        // Edit wilayah
        $this->put(route('admin.wilayah.update', $wilayah), [
            'nama'      => 'Pangalengan Baru',
            'tipe'      => 'Kecamatan',
            'kode_pos'  => '40379',
            'deskripsi' => 'Diperbarui.',
        ])->assertRedirect(route('admin.wilayah.index'));

        $this->assertDatabaseHas('wilayahs', [
            'id'       => $wilayah->id,
            'nama'     => 'Pangalengan Baru',
            'kode_pos' => '40379',
        ]);

        // Hapus wilayah
        $this->delete(route('admin.wilayah.destroy', $wilayah))
            ->assertRedirect(route('admin.wilayah.index'));

        $this->assertDatabaseMissing('wilayahs', ['id' => $wilayah->id]);
    }

    public function test_validasi_kode_pos_wilayah_maksimal_10_karakter(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.wilayah.store'), [
                'nama'     => 'Wilayah Kode Pos Panjang',
                'tipe'     => 'Kecamatan',
                'kode_pos' => '12345678901',
            ])
            ->assertSessionHasErrors('kode_pos');
    }
}
