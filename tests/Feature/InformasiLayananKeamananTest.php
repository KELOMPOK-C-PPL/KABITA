<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * SCRUM-35 / SCRUM-51: Uji keamanan halaman publik Informasi Layanan
 */
class InformasiLayananKeamananTest extends TestCase
{
    use DatabaseMigrations;

    public function test_nama_kategori_dinas_dan_ikon_di_escape(): void
    {
        Kategori::create([
            'nama_kategori' => '<script>alert("kategori")</script>',
            'dinas_terkait' => '<img src=x onerror=alert("dinas")>',
            'ikon' => '<b>x</b>',
            'warna' => '#000000',
        ]);

        $response = $this->get(route('informasi-layanan.index', ['q' => '<script>alert("query")</script>']));

        $response->assertStatus(200);
        $response->assertDontSee('<script>alert("kategori")</script>', false);
        $response->assertDontSee('<img src=x onerror=alert("dinas")>', false);
        $response->assertDontSee('<b>x</b>', false);
        $response->assertDontSee('<script>alert("query")</script>', false);
        $response->assertSee('<script>alert("kategori")</script>');
    }

    public function test_data_laporan_dan_pelapor_tidak_bocor_lewat_ringkasan(): void
    {
        $kategori = $this->buatKategori();

        foreach ([Laporan::STATUS_PENDING, Laporan::STATUS_DITOLAK, Laporan::STATUS_DIPROSES] as $i => $status) {
            $this->buatLaporan($kategori, "KBT-2026SEC{$i}", $status);
        }

        $response = $this->get(route('informasi-layanan.index'));

        $response->assertStatus(200);
        $response->assertSeeText('1 Laporan Dipublikasikan (0 Tuntas)');
        $response->assertDontSee('KBT-2026SEC');
        $response->assertDontSee('Judul Rahasia');
        $response->assertDontSee('Pelapor Rahasia');
        $response->assertDontSee('081200000000');
    }

    public function test_jumlah_query_tidak_bertambah_mengikuti_banyaknya_data(): void
    {
        $kategori = $this->buatKategori();
        $hitungQuery = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('informasi-layanan.index'))->assertStatus(200);

            return count(DB::getQueryLog());
        };

        $sebelum = $hitungQuery();

        for ($i = 0; $i < 10; $i++) {
            $this->buatKategori();
            $this->buatLaporan($kategori, "KBT-2026QRY{$i}", Laporan::STATUS_SELESAI);
        }

        $this->assertSame($sebelum, $hitungQuery());
    }

    private function buatKategori(): Kategori
    {
        return Kategori::create([
            'nama_kategori' => 'Jalan Rusak',
            'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
            'ikon' => '🕳️',
            'warna' => '#EF4444',
        ]);
    }

    private function buatLaporan(Kategori $kategori, string $kodeTiket, string $status): Laporan
    {
        return Laporan::create([
            'kode_tiket' => $kodeTiket,
            'kategori_id' => $kategori->id,
            'judul' => 'Judul Rahasia',
            'nama_pelapor' => 'Pelapor Rahasia',
            'kontak_pelapor' => '081200000000',
            'latitude' => -7.0250,
            'longitude' => 107.5190,
            'wilayah' => 'Soreang',
            'deskripsi' => 'Deskripsi laporan untuk uji keamanan.',
            'tingkat_keparahan' => 'sedang',
            'status' => $status,
        ]);
    }
}
