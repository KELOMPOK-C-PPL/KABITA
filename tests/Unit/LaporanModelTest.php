<?php

namespace Tests\Unit;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_guest_report_dan_nama_pelapor_display_bekerja_sesuai_tipe_pelapor(): void
    {
        $guestLaporan = new Laporan([
            'user_id'      => null,
            'nama_pelapor' => 'Andi Tamu',
        ]);

        $this->assertTrue($guestLaporan->isGuestReport());
        $this->assertSame('Andi Tamu', $guestLaporan->nama_pelapor_display);

        $anonLaporan = new Laporan(['user_id' => null, 'nama_pelapor' => null]);
        $this->assertSame('Warga (Tamu)', $anonLaporan->nama_pelapor_display);

        $user = User::create([
            'name'      => 'Warga Terdaftar',
            'email'     => 'warga_unit@kabita.test',
            'password'  => bcrypt('password'),
            'role'      => 'warga',
            'is_active' => true,
        ]);

        $wargaLaporan = new Laporan(['user_id' => $user->id]);
        $wargaLaporan->setRelation('user', $user);

        $this->assertFalse($wargaLaporan->isGuestReport());
        $this->assertSame('Warga Terdaftar', $wargaLaporan->nama_pelapor_display);
    }

    public function test_generate_kode_tiket_memiliki_format_resmi_kabita(): void
    {
        $kode = Laporan::generateKodeTiket();

        $this->assertMatchesRegularExpression('/^KBT-' . date('Y') . '[A-Z0-9]{4}$/', $kode);
    }

    public function test_badge_dan_keparahan_color_accessor(): void
    {
        $laporan = new Laporan([
            'status'            => Laporan::STATUS_DIVERIFIKASI,
            'tingkat_keparahan' => 'tinggi',
        ]);

        $this->assertSame('blue', $laporan->badge_color);
        $this->assertSame('red', $laporan->keparahan_color);
    }
}
