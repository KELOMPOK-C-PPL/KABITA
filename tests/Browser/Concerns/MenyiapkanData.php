<?php

namespace Tests\Browser\Concerns;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

trait MenyiapkanData
{
    protected User $admin;

    protected function siapkanDatabaseDanAdmin(): void
    {
        // Pengaman: jangan pernah migrate:fresh ke database bersama.
        if (config('database.default') !== 'sqlite') {
            $this->fail('Dusk harus memakai SQLite lokal (cek .env.dusk.local)!');
        }

        Browser::$waitSeconds = 20;

        Artisan::call('migrate:fresh', ['--force' => true]);

        $this->admin = User::create([
            'name'      => 'Admin Data Dusk',
            'email'     => 'admin.data@kabita.test',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);
    }

    protected function loginSebagaiAdmin(Browser $browser): Browser
    {
        // loginAs membuat sesi login langsung, tanpa mengetik di form login.
        return $browser->loginAs($this->admin)
            ->visit('/admin')
            ->waitForLocation('/admin');
    }

    protected function buatLaporan(string $tiket, string $judul, string $wilayah, string $status = Laporan::STATUS_DIVERIFIKASI, string $keparahan = 'sedang'): Laporan
    {
        $warga = User::firstOrCreate(
            ['email' => 'warga.data@kabita.test'],
            ['name' => 'Warga Data Dusk', 'password' => Hash::make('password'), 'role' => 'warga', 'is_active' => true]
        );

        $kategori = Kategori::firstOrCreate(
            ['slug' => 'jalan-data-dusk'],
            ['nama_kategori' => 'Jalan Data Dusk', 'ikon' => 'J', 'warna' => '#0052CC', 'dinas_terkait' => 'Dinas Pekerjaan Umum']
        );

        return Laporan::create([
            'kode_tiket'        => $tiket,
            'user_id'           => $warga->id,
            'kategori_id'       => $kategori->id,
            'judul'             => $judul,
            'latitude'          => -6.9175,
            'longitude'         => 107.6191,
            'wilayah'           => $wilayah,
            'deskripsi'         => 'Deskripsi uji untuk ' . $judul . '.',
            'tingkat_keparahan' => $keparahan,
            'status'            => $status,
        ]);
    }
}
