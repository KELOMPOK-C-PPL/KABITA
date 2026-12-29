<?php

namespace Tests\Feature;

use App\Models\Transportasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportasiTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
    }

    private function moda(array $data = []): Transportasi
    {
        return Transportasi::create($data + [
            'nama_moda' => 'Bus Kota',
            'tipe' => 'Bus',
            'kode_trayek' => 'BK-01',
            'rute_asal' => 'Cicaheum',
            'rute_tujuan' => 'Leuwipanjang',
            'titik_pemberhentian' => 'Kosambi - Alun-Alun',
            'jadwal_operasional' => '06:00 - 20:00 WIB',
            'tarif' => 'Rp 4.000',
            'status_operasional' => 'normal',
            'is_active' => true,
        ]);
    }

    public function test_pencarian_halte_menghormati_jenis_status_dan_visibilitas(): void
    {
        $bus = $this->moda();
        $this->moda(['is_active' => false]);
        $this->moda(['tipe' => 'Angkot']);
        $this->moda(['status_operasional' => 'perbaikan']);
        $this->moda(['titik_pemberhentian' => 'Terminal Utara']);

        $this->get(route('transportasi.index', ['q' => 'Kosambi', 'tipe' => 'Bus', 'status' => 'normal']))
            ->assertOk()
            ->assertViewHas('transportasis', fn ($rows) => $rows->pluck('id')->all() === [$bus->id]);
    }

    public function test_simbol_pada_kode_trayek_dicari_secara_harfiah(): void
    {
        $this->moda();
        $target = $this->moda(['kode_trayek' => 'BK_50%!']);
        foreach (['_', '%', '!', 'BK_50%!'] as $q) {
            $this->assertSame([$target->id], Transportasi::search($q)->pluck('id')->all());
        }
    }

    public function test_detail_menampilkan_status_tanpa_garis_bawah(): void
    {
        $bus = $this->moda(['status_operasional' => 'tidak_beroperasi']);
        $this->get(route('transportasi.show', $bus))->assertOk()->assertSeeText('Tidak Beroperasi')
            ->assertDontSeeText('Tidak_beroperasi');
    }

    public function test_statistik_menghitung_semua_moda_publik_sebelum_filter(): void
    {
        $this->moda();
        $this->moda(['status_operasional' => 'tidak_beroperasi']);
        $this->moda(['is_active' => false]);
        $stats = $this->get(route('transportasi.index', ['status' => 'normal']))->assertOk()->viewData('stats');

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['tidak_beroperasi']);
        $this->assertSame(0, $stats['perbaikan']);
    }

    public function test_urutan_halte_mengabaikan_baris_kosong_dan_mempertahankan_tanda_hubung(): void
    {
        $bus = $this->moda(['titik_pemberhentian' => "A - Alun-Alun, ,\r\n0\nB,"]);
        $this->get(route('transportasi.show', $bus))->assertOk()
            ->assertSeeTextInOrder(['Halte #1', 'Alun-Alun', 'Halte #2', 'Halte #3', 'Halte #4'])
            ->assertDontSeeText('Halte #5');
    }

    public function test_pemisah_saja_bukan_daftar_halte(): void
    {
        $this->loginAdmin();
        $bus = $this->moda();
        $data = $bus->only($bus->getFillable());
        $data['titik_pemberhentian'] = ', - ,';
        $this->put(route('admin.transportasi.update', $bus), $data)
            ->assertSessionHasErrors('titik_pemberhentian');
        $this->assertSame('Kosambi - Alun-Alun', $bus->fresh()->titik_pemberhentian);
    }

    public function test_formulir_menampilkan_kesalahan_selain_nama_moda(): void
    {
        $this->loginAdmin();
        $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put(
            'default', new \Illuminate\Support\MessageBag(['tarif' => ['Tarif perlu diisi.']])
        )])->get(route('admin.transportasi.create'))->assertOk()->assertSeeText('Tarif perlu diisi.');
    }

    public function test_formulir_baru_mempertahankan_pilihan_setelah_validasi_gagal(): void
    {
        $this->loginAdmin();
        $form = route('admin.transportasi.create');
        $this->from($form)->post(route('admin.transportasi.store'), [
            'tipe' => 'Kereta', 'status_operasional' => 'perbaikan',
        ])->assertSessionHasErrors('nama_moda');
        $this->get($form)->assertOk()->assertSee('value="Kereta" selected', false)
            ->assertSee('value="perbaikan" selected', false);
    }

    public function test_admin_dapat_membedakan_visibilitas_dari_status_operasional(): void
    {
        $this->loginAdmin();
        $this->moda(['is_active' => false]);
        $this->moda(['status_operasional' => 'tidak_beroperasi']);
        $this->get(route('admin.transportasi.index'))->assertOk()
            ->assertSeeText('Disembunyikan')->assertSeeText('Tampil di publik');
    }

    public function test_admin_mencari_trayek_berdasarkan_status(): void
    {
        $this->loginAdmin();
        $this->moda();
        $bus = $this->moda(['status_operasional' => 'perbaikan']);
        $this->moda(['status_operasional' => 'perbaikan', 'kode_trayek' => 'AK-01']);
        $this->get(route('admin.transportasi.index', ['q' => 'BK', 'status' => 'perbaikan']))
            ->assertOk()->assertSee('value="BK"', false)
            ->assertViewHas('transportasis', fn ($rows) => $rows->pluck('id')->all() === [$bus->id]);
    }

    public function test_admin_memfilter_moda_tersembunyi_berdasarkan_jenis(): void
    {
        $this->loginAdmin();
        $this->moda(['is_active' => false]);
        $this->moda(['tipe' => 'Kereta']);
        $target = $this->moda(['tipe' => 'Kereta', 'is_active' => false]);
        $this->get(route('admin.transportasi.index', ['tipe' => 'Kereta', 'visibility' => 'hidden']))
            ->assertOk()->assertViewHas('transportasis', fn ($rows) => $rows->pluck('id')->all() === [$target->id])
            ->assertDontSee('href="'.route('transportasi.show', $target).'"', false);
    }

    public function test_paginasi_admin_hanya_mempertahankan_filter_valid(): void
    {
        $this->loginAdmin();
        for ($n = 0; $n < 11; $n++) {
            $last = $this->moda(['kode_trayek' => "0-$n"]);
        }
        $response = $this->get(route('admin.transportasi.index', [
            'q' => '0', 'status' => ['normal'], 'tipe' => 'Bus', 'visibility' => 'lain', 'page' => 2,
        ]))->assertOk();
        $rows = $response->viewData('transportasis');
        $this->assertSame([$last->id], $rows->pluck('id')->all());
        parse_str(parse_url($rows->previousPageUrl(), PHP_URL_QUERY), $query);
        $this->assertEquals(['q' => '0', 'tipe' => 'Bus', 'page' => '1'], $query);
    }

    public function test_halaman_kedua_hanya_memuat_sisa_hasil_publik(): void
    {
        $this->moda(['is_active' => false]);
        for ($n = 0; $n < 13; $n++) {
            $last = $this->moda();
        }
        $rows = $this->get(route('transportasi.index', ['q' => 'BK', 'page' => 2]))
            ->assertOk()->viewData('transportasis');

        $this->assertSame(13, $rows->total());
        $this->assertSame([$last->id], $rows->pluck('id')->all());
        $this->assertStringContainsString('q=BK', $rows->previousPageUrl());
    }

    public function test_kembali_dari_detail_mempertahankan_halaman_dan_filter(): void
    {
        $bus = $this->moda();
        $filters = ['q' => '0', 'tipe' => 'Bus', 'page' => 2];
        $this->get(route('transportasi.show', ['transportasi' => $bus, ...$filters, 'status' => 'lain']))
            ->assertOk()->assertSee(route('transportasi.index', $filters));
    }

    public function test_formulir_tetap_dapat_dibuka_setelah_masukan_bukan_teks(): void
    {
        $this->loginAdmin();
        $url = route('admin.transportasi.create');
        $this->from($url)->post(route('admin.transportasi.store'), [
            'nama_moda' => ['Bus'], 'tarif' => 'Rp 5.000',
        ])->assertSessionHasErrors('nama_moda');
        $this->get($url)->assertOk()->assertSee('Rp 5.000')->assertSeeText('Periksa kembali data transportasi.');
    }

    public function test_pemisah_di_awal_dan_akhir_tidak_menjadi_nama_halte(): void
    {
        $this->assertSame(['Alun-Alun', 'Pasar'], Transportasi::parseStops('- Alun-Alun - Pasar -'));
        $this->assertSame([], Transportasi::parseStops('-'));
        $this->assertSame(['K-1'], Transportasi::parseStops('K-1'));
    }
}
