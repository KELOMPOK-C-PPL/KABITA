# Pemeriksaan transportasi umum (FR-21 sampai FR-26)

Gunakan basis data pengujian lokal. Jalankan `php vendor/bin/phpunit --filter Transportasi` dengan konfigurasi SQLite dalam memori dari `phpunit.xml` dan APP_KEY pengujian.

## Urutan halte

Pada formulir tambah dan ubah, masukkan `- Kosambi - Alun-Alun, Pasar -` lalu tambahkan satu baris berisi `K-1`. Halaman detail harus menampilkan empat halte berurutan. Tanda hubung di dalam nama tetap utuh. Koma, baris baru, dan tanda hubung yang berdiri sendiri memisahkan halte. Pemisah di awal atau akhir tidak menghasilkan nomor tambahan. Masukan yang hanya berisi pemisah harus ditolak.

## Daftar publik dan admin

1. Siapkan dua rute dengan status Tidak Beroperasi. Sembunyikan salah satunya. Hanya rute yang dipublikasikan yang masuk statistik publik dan bisa dibuka oleh pengunjung.
2. Cari kode trayek yang mengandung garis bawah. Pastikan hasil hanya memuat kode atau teks yang benar-benar mengandung karakter tersebut.
3. Dengan lebih dari 12 hasil publik, buka detail dari halaman kedua dan kembali melalui tautan di halaman detail. Periksa halaman dan filter pencarian.
4. Di halaman admin, kombinasikan filter jenis, status, dan visibilitas. Pastikan rute tersembunyi tetap bisa diedit dan tidak memiliki tautan detail publik.
