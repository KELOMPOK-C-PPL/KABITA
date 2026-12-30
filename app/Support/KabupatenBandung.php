<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

final class KabupatenBandung
{
    /**
     * 31 kecamatan yang termasuk wilayah administratif Kabupaten Bandung.
     * Kecamatan Kota Bandung sengaja tidak dimasukkan ke daftar ini.
     */
    public const KECAMATAN = [
        'Arjasari',
        'Baleendah',
        'Banjaran',
        'Bojongsoang',
        'Cangkuang',
        'Cicalengka',
        'Cikancung',
        'Cileunyi',
        'Cilengkrang',
        'Cimaung',
        'Cimenyan',
        'Ciparay',
        'Ciwidey',
        'Dayeuhkolot',
        'Ibun',
        'Katapang',
        'Kertasari',
        'Kutawaringin',
        'Majalaya',
        'Margaasih',
        'Margahayu',
        'Nagreg',
        'Pacet',
        'Pameungpeuk',
        'Pangalengan',
        'Paseh',
        'Pasirjambu',
        'Rancaekek',
        'Rancabali',
        'Solokanjeruk',
        'Soreang',
    ];

    // Bounding box keselamatan untuk validasi server. Validasi visual yang lebih
    // presisi dilakukan oleh polygon GeoJSON pada peta di browser.
    public const MIN_LATITUDE = -7.34;
    public const MAX_LATITUDE = -6.79;
    public const MIN_LONGITUDE = 107.23;
    public const MAX_LONGITUDE = 107.95;

    public static function kecamatan(): array
    {
        return self::KECAMATAN;
    }

    public static function containsInServiceBounds(float $latitude, float $longitude): bool
    {
        return $latitude >= self::MIN_LATITUDE
            && $latitude <= self::MAX_LATITUDE
            && $longitude >= self::MIN_LONGITUDE
            && $longitude <= self::MAX_LONGITUDE;
    }

    public static function constrainQueryToServiceBounds(Builder $query): Builder
    {
        return $query
            ->whereBetween('latitude', [self::MIN_LATITUDE, self::MAX_LATITUDE])
            ->whereBetween('longitude', [self::MIN_LONGITUDE, self::MAX_LONGITUDE]);
    }

    private function __construct()
    {
    }
}
