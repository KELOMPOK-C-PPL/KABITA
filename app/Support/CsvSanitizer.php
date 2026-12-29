<?php

namespace App\Support;

/**
 * Pengaman sel CSV agar teks dari pengguna tidak dibaca sebagai rumus
 * oleh Microsoft Excel atau Google Sheets (CSV injection).
 */
final class CsvSanitizer
{
    /** Awalan yang dianggap sebagai awal rumus pada aplikasi spreadsheet. */
    private const PREFIX_BERBAHAYA = ['=', '+', '-', '@', "\t", "\r", "\n"];

    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (in_array($value[0], self::PREFIX_BERBAHAYA, true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function __construct()
    {
    }
}
