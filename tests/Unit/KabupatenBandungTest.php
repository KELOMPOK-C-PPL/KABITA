<?php

namespace Tests\Unit;

use App\Support\KabupatenBandung;
use PHPUnit\Framework\TestCase;

class KabupatenBandungTest extends TestCase
{
    public function test_daftar_kecamatan_berjumlah_31(): void
    {
        $this->assertCount(31, KabupatenBandung::kecamatan());
    }

    public function test_daftar_kecamatan_memuat_soreang_dan_tidak_memuat_kota_bandung(): void
    {
        $this->assertContains('Soreang', KabupatenBandung::kecamatan());
        $this->assertNotContains('Coblong', KabupatenBandung::kecamatan());
    }

    public function test_koordinat_di_dalam_wilayah_layanan_diterima(): void
    {
        $this->assertTrue(KabupatenBandung::containsInServiceBounds(-7.02, 107.52));
    }

    public function test_koordinat_di_luar_wilayah_layanan_ditolak(): void
    {
        $this->assertFalse(KabupatenBandung::containsInServiceBounds(-6.17, 106.82));
        $this->assertFalse(KabupatenBandung::containsInServiceBounds(-7.02, 108.50));
    }

    public function test_batas_tepat_masih_dianggap_di_dalam(): void
    {
        $this->assertTrue(KabupatenBandung::containsInServiceBounds(
            KabupatenBandung::MIN_LATITUDE,
            KabupatenBandung::MIN_LONGITUDE
        ));
    }
}
