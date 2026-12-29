# Breakdown Sprint 1 — Fadhil Nico

Dokumen ini merangkum fitur Sprint 1 yang dikerjakan dan improvement yang diterapkan pada KABITA.

## Scope Jira Sprint 1

| Issue | Fitur | Area kode utama |
| --- | --- | --- |
| SCRUM-15 | Mengelola Data Transportasi | `Transportasi`, controller transportasi publik/admin, view transportasi |
| SCRUM-32 | Mengunggah Dokumentasi Laporan | controller laporan warga/guest, model `Laporan`, form buat laporan |

## Improvement SCRUM-15 — Mengelola Data Transportasi

- Query pencarian, tipe, status, dan data aktif dipusatkan menjadi local scope pada model `Transportasi`.
- Filter publik divalidasi menggunakan daftar tipe dan status yang tersedia sehingga nilai filter yang tidak valid tidak menyebabkan query atau halaman error.
- Data transportasi tidak aktif tidak dapat dibuka melalui halaman publik.
- Checkbox status aktif pada form admin selalu disimpan sesuai nilai aktual checkbox, termasuk saat checkbox tidak dicentang.
- Validasi tipe dan status admin menggunakan aturan yang sama dengan model.
- Ditambahkan pengujian untuk filter tidak valid, akses transportasi tidak aktif, validasi admin, dan perubahan visibility.

## Improvement SCRUM-32 — Mengunggah Dokumentasi Laporan

- Aturan file dokumentasi dipusatkan pada model `Laporan` agar form warga dan form guest memiliki aturan yang konsisten.
- Dokumentasi dibatasi pada format JPG, JPEG, PNG, atau WebP dengan ukuran maksimal 5 MB.
- Pesan validasi dibuat lebih mudah dipahami warga ketika file bukan gambar, format tidak sesuai, atau ukuran terlalu besar.
- Form buat laporan menampilkan preview foto, nama file, dan tombol hapus sebelum laporan dikirim.
- Ditambahkan pengujian upload foto yang valid, penyimpanan file, tampilan detail, dan penolakan file PDF.

## Verifikasi

Perintah pengujian yang digunakan:

```bash
php artisan test
```

Pengujian fitur terkait dapat dijalankan lebih cepat dengan:

```bash
php artisan test --filter='ProposalFunctionalRequirementsTest|KelolaLaporanTest'
```

