<?php

namespace App\Services;

class KabupatenBandungService
{
    /**
     * Daftar 31 Kecamatan resmi di Kabupaten Bandung
     */
    public const KECAMATAN = [
        'Arjasari',
        'Baleendah',
        'Banjaran',
        'Bojongsoang',
        'Cangkuang',
        'Cicalengka',
        'Cikancung',
        'Cilengkrang',
        'Cileunyi',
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
        'Rancabali',
        'Rancaekek',
        'Solokanjeruk',
        'Soreang',
    ];

    public const DEFAULT_LAT = -7.0252;
    public const DEFAULT_LNG = 107.5197;

    public const MIN_LAT = -7.30976;
    public const MAX_LAT = -6.81285;
    public const MIN_LNG = 107.25103;
    public const MAX_LNG = 107.93843;

    private static ?array $polygonCoordinates = null;

    /**
     * Memuat koordinat ring poligon Kabupaten Bandung dari GeoJSON
     */
    public static function getPolygonCoordinates(): array
    {
        if (self::$polygonCoordinates !== null) {
            return self::$polygonCoordinates;
        }

        $path = function_exists('public_path')
            ? public_path('geojson/kabupaten-bandung.geojson')
            : dirname(__DIR__, 2) . '/public/geojson/kabupaten-bandung.geojson';
        if (!file_exists($path)) {
            return [];
        }

        $json = json_decode(file_get_contents($path), true);
        if (isset($json['features'][0]['geometry']['coordinates'][0])) {
            self::$polygonCoordinates = $json['features'][0]['geometry']['coordinates'][0];
        } else {
            self::$polygonCoordinates = [];
        }

        return self::$polygonCoordinates;
    }

    /**
     * Memeriksa apakah suatu titik koordinat (lat, lng) berada di dalam Kabupaten Bandung
     */
    public static function isInside(float $lat, float $lng): bool
    {
        // 1. Cek batas kotak (Bounding Box)
        if ($lat < self::MIN_LAT || $lat > self::MAX_LAT || $lng < self::MIN_LNG || $lng > self::MAX_LNG) {
            return false;
        }

        // 2. Cek titik di dalam poligon dengan algoritma Ray-Casting
        $polygon = self::getPolygonCoordinates();
        if (empty($polygon)) {
            return true; // Jika poligon belum tersedia, loloskan
        }

        $inside = false;
        $count = count($polygon);
        $j = $count - 1;

        for ($i = 0; $i < $count; $i++) {
            $xi = $polygon[$i][0]; // longitude
            $yi = $polygon[$i][1]; // latitude
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];

            $intersect = (($yi > $lat) !== ($yj > $lat)) &&
                ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi);

            if ($intersect) {
                $inside = !$inside;
            }

            $j = $i;
        }

        return $inside;
    }
}
