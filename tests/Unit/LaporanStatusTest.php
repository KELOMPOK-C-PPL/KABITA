<?php

namespace Tests\Unit;

use App\Models\Laporan;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class LaporanStatusTest extends TestCase
{
    public function test_label_status_sesuai_untuk_setiap_status(): void
    {
        $label = [
            Laporan::STATUS_PENDING => 'Menunggu Verifikasi',
            Laporan::STATUS_DIVERIFIKASI => 'Terverifikasi',
            Laporan::STATUS_DIPROSES => 'Sedang Ditindaklanjuti',
            Laporan::STATUS_SELESAI => 'Selesai Ditangani',
            Laporan::STATUS_DITOLAK => 'Ditolak',
        ];

        foreach ($label as $status => $teks) {
            $laporan = new Laporan();
            $laporan->status = $status;
            $this->assertSame($teks, $laporan->status_label);
        }
    }

    public function test_isSelesai_dan_isDitolak_hanya_benar_pada_statusnya(): void
    {
        $laporan = new Laporan();
        $laporan->status = Laporan::STATUS_SELESAI;
        $this->assertTrue($laporan->isSelesai());
        $this->assertFalse($laporan->isDitolak());

        $laporan->status = Laporan::STATUS_DITOLAK;
        $this->assertFalse($laporan->isSelesai());
        $this->assertTrue($laporan->isDitolak());
    }

    public function test_pengecekan_role_user(): void
    {
        $dinas = new User();
        $dinas->role = 'dinas';
        $this->assertTrue($dinas->isDinas());
        $this->assertTrue($dinas->isAdminOrDinas());
        $this->assertFalse($dinas->isAdmin());

        $warga = new User();
        $warga->role = 'warga';
        $this->assertTrue($warga->isWarga());
        $this->assertFalse($warga->isAdminOrDinas());
    }
}
