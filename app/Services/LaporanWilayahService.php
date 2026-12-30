<?php

namespace App\Services;

use App\Support\KabupatenBandung;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final class LaporanWilayahService
{
    public function daftarWilayah(): array
    {
        return KabupatenBandung::kecamatan();
    }

    public function isWithinServiceBounds(float $latitude, float $longitude): bool
    {
        return KabupatenBandung::containsInServiceBounds($latitude, $longitude);
    }

    public function ensurePoint(?string $wilayah, float $latitude, float $longitude, bool $wilayahOptional = false): void
    {
        $errors = [];
        $wilayah = trim((string) $wilayah);

        if ((! $wilayahOptional || $wilayah !== '') && ! in_array($wilayah, $this->daftarWilayah(), true)) {
            $errors['wilayah'] = 'Wilayah harus merupakan kecamatan di Kabupaten Bandung.';
        }

        if (! KabupatenBandung::containsInServiceBounds($latitude, $longitude)) {
            $errors['latitude'] = 'Titik lokasi harus berada di dalam wilayah Kabupaten Bandung.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function reverseAddress(float $latitude, float $longitude, int $timeout = 5): ?array
    {
        $cacheKey = sprintf(
            'kabita.reverse-wilayah.%s.%s',
            number_format($latitude, 5, '.', ''),
            number_format($longitude, 5, '.', '')
        );

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($latitude, $longitude, $timeout) {
            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'KABITA/1.0 (laporan warga)',
                ])
                    ->acceptJson()
                    ->timeout($timeout)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format'          => 'jsonv2',
                        'lat'             => $latitude,
                        'lon'             => $longitude,
                        'zoom'            => 18,
                        'addressdetails'  => 1,
                        'accept-language' => 'id',
                    ]);

                return $response->successful() ? $response->json() : null;
            } catch (\Throwable $exception) {
                report($exception);

                return null;
            }
        });
    }

    public function checkSelectedWilayah(string $wilayah, float $latitude, float $longitude): array
    {
        if (! in_array($wilayah, $this->daftarWilayah(), true)) {
            return $this->result([
                'valid'   => false,
                'status'  => 'invalid',
                'message' => 'Kecamatan yang dipilih belum tersedia dalam data wilayah.',
            ], 422);
        }

        if (! KabupatenBandung::containsInServiceBounds($latitude, $longitude)) {
            return $this->result([
                'valid'   => false,
                'status'  => 'out_of_area',
                'message' => 'Titik peta berada di luar Kabupaten Bandung. Silakan pilih titik di dalam wilayah Kabupaten Bandung.',
            ]);
        }

        $address = $this->reverseAddress($latitude, $longitude);
        $address = is_array($address) ? ($address['address'] ?? []) : [];

        if ($address === []) {
            return $this->result([
                'valid'   => false,
                'status'  => 'unavailable',
                'message' => 'Lokasi belum dapat diverifikasi. Silakan tunggu sebentar lalu pilih ulang titik peta.',
            ], 503);
        }

        $candidates = collect([
            'city_district', 'district', 'town', 'municipality',
            'county', 'village', 'suburb',
        ])
            ->map(fn (string $field) => $address[$field] ?? null)
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->values();
        $target = $this->normalize($wilayah);
        $matched = $candidates->first(fn (string $candidate) => $this->normalize($candidate) === $target);

        if ($matched) {
            return $this->result([
                'valid'            => true,
                'status'           => 'valid',
                'detected_wilayah' => $matched,
                'message'          => "Titik peta sesuai dengan Kecamatan {$wilayah}.",
            ]);
        }

        $detectedWilayah = $candidates->first();

        return $this->result([
            'valid'            => false,
            'status'           => 'mismatch',
            'detected_wilayah' => $detectedWilayah,
            'message'          => $detectedWilayah
                ? "Titik peta terdeteksi di {$detectedWilayah}, bukan Kecamatan {$wilayah}. Silakan sesuaikan pilihan wilayah atau pindahkan titik peta."
                : 'Kecamatan pada titik peta belum dapat dikenali. Silakan pindahkan titik peta dan coba lagi.',
        ]);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\b(kecamatan|kec\.?)\b/u', ' ', $value) ?? $value;
        $value = preg_replace('/[^\pL\pN]+/u', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function result(array $payload, int $httpStatus = 200): array
    {
        return ['payload' => $payload, 'http_status' => $httpStatus];
    }
}
