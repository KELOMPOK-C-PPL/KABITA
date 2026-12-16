<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    /**
     * Mengisi data kategori laporan beserta dinas terkait, ikon, dan warna.
     */
    public function run(): void
    {
        $kategoris = [
            [
                'nama_kategori' => 'Banjir & Genangan Air',
                'dinas_terkait' => 'Badan Penanggulangan Bencana Daerah (BPBD)',
                'ikon' => '🌊',
                'warna' => '#3B82F6',
            ],
            [
                'nama_kategori' => 'Jalan Rusak / Berlubang',
                'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
                'ikon' => '🕳️',
                'warna' => '#EF4444',
            ],
            [
                'nama_kategori' => 'Drainase / Saluran Air Tersumbat',
                'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
                'ikon' => '🚰',
                'warna' => '#0EA5E9',
            ],
            [
                'nama_kategori' => 'Lalu Lintas / Kemacetan',
                'dinas_terkait' => 'Dinas Perhubungan Kabupaten Bandung',
                'ikon' => '🚦',
                'warna' => '#8B5CF6',
            ],
            [
                'nama_kategori' => 'Lampu PJU Mati',
                'dinas_terkait' => 'Dinas Perhubungan Kabupaten Bandung',
                'ikon' => '💡',
                'warna' => '#EAB308',
            ],
            [
                'nama_kategori' => 'Fasilitas Transportasi / Halte Rusak',
                'dinas_terkait' => 'Dinas Perhubungan Kabupaten Bandung',
                'ikon' => '🚏',
                'warna' => '#6366F1',
            ],
            [
                'nama_kategori' => 'Sampah Liar',
                'dinas_terkait' => 'Dinas Lingkungan Hidup Kabupaten Bandung',
                'ikon' => '🗑️',
                'warna' => '#F59E0B',
            ],
            [
                'nama_kategori' => 'Kawasan Padat / Kumuh',
                'dinas_terkait' => 'Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) Kabupaten Bandung',
                'ikon' => '🏘️',
                'warna' => '#10B981',
            ],
            [
                'nama_kategori' => 'Pohon Tumbang / Rawan Bencana',
                'dinas_terkait' => 'Badan Penanggulangan Bencana Daerah (BPBD)',
                'ikon' => '🌳',
                'warna' => '#16A34A',
            ],
        ];

        foreach ($kategoris as $kategori) {
            Kategori::updateOrCreate(
                ['nama_kategori' => $kategori['nama_kategori']],
                $kategori
            );
        }
    }
}
