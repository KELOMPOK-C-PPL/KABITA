# KABITA — Kabupaten Bandung Informasi Transformasi dan Aspirasi

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel)](https://laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css)](https://tailwindcss.com)
[![Leaflet](https://img.shields.io/badge/Leaflet-1.9.4-199900?style=for-the-badge&logo=leaflet)](https://leafletjs.com)
[![SDG 11](https://img.shields.io/badge/SDG_11-Sustainable_Cities-FD9D24?style=for-the-badge)](https://sdgs.un.org/goals/goal11)

**KABITA (Kabupaten Bandung Informasi Transformasi dan Aspirasi)** adalah aplikasi web terintegrasi untuk **pelaporan masalah fasilitas & lingkungan wilayah** secara geospasial serta **pemantauan rute, jadwal, dan status operasional transportasi umum** di wilayah Kabupaten Bandung. Dikembangkan oleh **Kelompok C — Proyek Perangkat Lunak (PPL) SI-48-09** menggunakan **Laravel 12 (MVC Native)**, **Tailwind CSS**, **Leaflet.js**, dan **Chart.js**.

---

## 🌟 Fitur Utama (34 Kebutuhan Fungsional / FR)

### A. Publik / Pengunjung (Tanpa Login)
- **Dashboard Utama Terintegrasi (FR-5)**: Ringkasan langsung laporan masuk, laporan tuntas, jumlah rute transportasi, status armada normal/terkendala, serta cuplikan laporan dan moda transportasi terbaru.
- **Peta Persebaran Masalah Interaktif (FR-19)**: Visualisasi titik laporan terverifikasi pada peta Leaflet lengkap dengan marker warna/ikon per kategori, pencarian, dan filter wilayah/kategori.
- **Pemantauan Transportasi Umum (FR-21, FR-22, FR-23, FR-26)**: Daftar moda transportasi (Bus, Angkot, Kereta/Feeder), pencarian rute asal–tujuan, detail urutan halte/titik pemberhentian, tarif, jadwal, dan status operasional (*Normal*, *Terkendala*, *Perbaikan*, *Tidak Beroperasi*).
- **Panduan & Informasi Layanan (FR-32)**: Halaman panduan alur pelaporan warga, daftar kategori permasalahan yang dilayani, dan cara memantau transportasi umum.

### B. Autentikasi & Profil Pengguna
- **Registrasi, Login, & Logout (FR-1, FR-2, FR-3)**: Pendaftaran akun warga baru serta autentikasi multi-role (`warga`, `admin`, `dinas`) dengan validasi input (FR-33) dan pembatasan hak akses rute via `RoleMiddleware` (FR-28).
- **Manajemen Profil (FR-4)**: Pembaruan nama, email, dan kata sandi pengguna terautentikasi.

### C. Warga (`role: warga`)
- **Membuat Laporan Masalah & Laporan Cepat (FR-6, FR-7, FR-8)**: Formulir pelaporan masalah dengan penentuan titik koordinat peta, pilihan wilayah & kategori, tingkat keparahan (`rendah`, `sedang`, `tinggi`), serta unggah foto dokumentasi. Tersedia juga mode **Laporan Cepat 1 Menit**.
- **Riwayat, Detail, & Pantau Status Laporan (FR-9, FR-10, FR-11)**: Memantau progres laporan milik sendiri (`Menunggu Verifikasi`, `Terverifikasi`, `Sedang Ditindaklanjuti`, `Selesai Ditangani`, `Ditolak`), mengajukan permohonan hapus laporan, serta berdiskusi melalui komentar.
- **Notifikasi Laporan (FR-29)**: Notifikasi otomatis saat laporan diverifikasi, diproses, atau diselesaikan oleh admin/dinas.

### D. Administrator & Instansi Dinas (`role: admin, dinas`)
- **Dashboard Analitik & Statistik Laporan (FR-20)**: Kartu ringkasan statistik, grafik laporan per kategori (*Doughnut Chart*), dan tren laporan 6 bulan terakhir (*Line Chart* Chart.js). Untuk akun **Dinas**, data otomatis difilter sesuai cakupan instansinya.
- **Kelola, Cari, & Filter Laporan Masuk (FR-12, FR-17, FR-18)**: Daftar seluruh laporan dengan pencarian kata kunci serta filter status, kategori, dan wilayah.
- **Verifikasi, Pembaruan Status, & Tindak Lanjut (FR-13, FR-14, FR-15, FR-30)**: Antrean verifikasi laporan `pending` (setujui/tolak beserta alasan), pembaruan status penanganan, pencatatan tindak lanjut petugas, persetujuan permohonan hapus, dan riwayat verifikasi.
- **Ekspor Data Laporan (FR-31)**: Unduh rekap data laporan dalam format CSV.
- **Kelola Data Master (FR-16, FR-24, FR-25, FR-27, FR-34)**:
  - **Pengguna (`users`)**: CRUD akun, pengaturan role (`warga`/`admin`/`dinas`), instansi dinas, dan status aktif.
  - **Kategori Masalah (`kategori`)**: CRUD kategori, ikon, warna badge, dan pemetaan dinas terkait.
  - **Transportasi & Jadwal (`transportasi`)**: CRUD moda transportasi, trayek, halte, jadwal, tarif, dan status operasional.
  - **Wilayah (`wilayah`)**: CRUD data master kecamatan/wilayah.

---

## 👥 Pembagian Modul Tim (Kelompok C)

| Anggota | Modul | Cakupan Fitur (FR) |
|---------|-------|--------------------|
| **Japar** | Autentikasi, Profil, Hak Akses & Validasi | FR-1, FR-2, FR-3, FR-4, FR-28, FR-33 |
| **Fadhil** | Pelaporan Sisi Warga | FR-6, FR-7, FR-8, FR-9, FR-10, FR-11 |
| **Kharisma** | Pengelolaan & Verifikasi Laporan Admin | FR-12, FR-13, FR-14, FR-15, FR-29, FR-30 |
| **Tikta** | Data Master, Pencarian & Filter | FR-16, FR-17, FR-18, FR-27, FR-34 |
| **Neta** | Dashboard, Analitik, Ekspor & Informasi | FR-5, FR-19, FR-20, FR-31, FR-32 |
| **Paris** | Transportasi Umum | FR-21, FR-22, FR-23, FR-24, FR-25, FR-26 |

---

## 🔑 Akun Demo (Seeder)

 Seluruh akun seeder menggunakan password default: `password`

| Role | Email | Instansi / Keterangan |
|------|-------|-----------------------|
| **Admin** | `admin@kabita.id` | Administrator Utama |
| **Dinas** | `dlh@bandung.go.id` | Dinas Lingkungan Hidup Kabupaten Bandung |
| **Dinas** | `dputr@bandung.go.id` | Dinas Pekerjaan Umum dan Tata Ruang (DPUTR) |
| **Dinas** | `bpbd@bandung.go.id` | Badan Penanggulangan Bencana Daerah (BPBD) |
| **Dinas** | `dishub@bandung.go.id` | Dinas Perhubungan Kabupaten Bandung |
| **Warga** | `warga@kabita.id` | Ahmad Fauzi (Mahasiswa) |
| **Warga** | `siti@kabita.id` | Siti Nurhaliza |
| **Warga** | `budi@kabita.id` | Budi Santoso |

---

## ⚙️ Persyaratan Sistem

- **PHP** >= 8.2 (dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `curl`, serta `pdo_mysql` jika memakai MySQL / MariaDB)
- **Composer** >= 2.x
- **Node.js & NPM** (opsional, untuk kompilasi aset Vite)
- **Database**: SQLite (bawaan) atau MySQL / MariaDB (XAMPP / Laragon)

---

## 🚀 Panduan Instalasi & Menjalankan

### 1. Clone Repository
```bash
git clone https://github.com/KELOMPOK-C-PPL/KABITA.git
cd KABITA
```

### 2. Install Dependensi
```bash
composer install
```

### 3. Konfigurasi Environment (`.env`)
```bash
cp .env.example .env
php artisan key:generate
```

Konfigurasi `.env.example` menggunakan SQLite. Buat file database lokal jika belum ada.

```bash
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

Untuk MySQL / MariaDB, buat database `kabita_bandung` terlebih dahulu, lalu sesuaikan konfigurasi di `.env` dengan server dan kredensial database yang digunakan.

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kabita_bandung
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrasi, Seeding, & Storage Link
```bash
php artisan migrate --seed
php artisan storage:link
```

### 5. Jalankan Server Lokal
```bash
php artisan serve
```
Buka **[http://127.0.0.1:8000](http://127.0.0.1:8000)** di browser.

### 6. Menjalankan Pengujian Otomatis (PHPUnit)
Pengujian berjalan menggunakan SQLite *in-memory* sesuai konfigurasi `phpunit.xml`:
```bash
php artisan test
```

---

## 📐 Ringkasan Model & Relasi Utama

- **`User`** (`warga` | `admin` | `dinas`) → `hasMany` **`Laporan`**, **`Komentar`**, **`Notifikasi`**, **`Verifikasi`**
- **`Kategori`** (termasuk `dinas_terkait`) → `hasMany` **`Laporan`**
- **`Laporan`** → `belongsTo` **`User`** & **`Kategori`**; `hasMany` **`Komentar`**, **`Notifikasi`**, & **`LaporanStatusLog`**; `hasOne` **`Verifikasi`**
- **`LaporanStatusLog`** → audit trail riwayat perubahan status laporan (`/lapor`, `/lacak`, dan halaman detail)
- **`Transportasi`** → data master moda, trayek, halte, jadwal, tarif, dan `status_operasional`
- **`Wilayah`** → data master kecamatan/wilayah pelaporan
- **`Lokasi`** → titik referensi/landmark (`belongsToMany` **`Kategori`**)

