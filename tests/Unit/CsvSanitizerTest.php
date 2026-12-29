<?php

namespace Tests\Unit;

use App\Support\CsvSanitizer;
use PHPUnit\Framework\TestCase;

class CsvSanitizerTest extends TestCase
{
    public function test_teks_berawalan_karakter_rumus_diberi_tanda_petik(): void
    {
        foreach (['=SUM(A1:A2)', '+62812', '-1+1', '@cmd', "\tteks", "\n=1+1"] as $teks) {
            $this->assertSame("'" . $teks, CsvSanitizer::cell($teks));
        }
    }

    public function test_teks_biasa_tidak_diubah(): void
    {
        $this->assertSame('Sampah Liar', CsvSanitizer::cell('Sampah Liar'));
        $this->assertSame('Jalan 5 = rusak', CsvSanitizer::cell('Jalan 5 = rusak'));
    }

    public function test_nilai_bukan_string_dan_string_kosong_dikembalikan_apa_adanya(): void
    {
        $this->assertSame('', CsvSanitizer::cell(''));
        $this->assertSame(-6.9, CsvSanitizer::cell(-6.9));
        $this->assertNull(CsvSanitizer::cell(null));
    }
}
