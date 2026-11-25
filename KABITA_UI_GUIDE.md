# KABITA UI & DESIGN SYSTEM GUIDE — Panduan Konsistensi Antarmuka Keseluruhan Website

> **Proyek:** KABITA — Kabupaten Bandung Informasi Transformasi dan Aspirasi  
> **Cakupan:** Seluruh Halaman Website (Publik, Autentikasi, Guest, Warga Terdaftar, Admin & Instansi Dinas)  
> **Tanggal Audit:** 25 November 2026  
> **Role:** UI/UX Engineer & Senior Frontend Blade Developer

---

## Daftar Isi

1. [Ringkasan Audit UI Keseluruhan Website](#1-ringkasan-audit-ui-keseluruhan-website)
2. [Design System & Tokens Resmi](#2-design-system--tokens-resmi)
3. [Standar Komponen UI Blade (`resources/views/components/`)](#3-standar-komponen-ui-blade-resourcesviewscomponents)
4. [Standar Layout Utama (`app.blade.php` & `dashboard.blade.php`)](#4-standar-layout-utama-appblade-php--dashboardblade-php)
5. [Blueprint UI Fitur Laporan (Guest, Warga, Admin)](#5-blueprint-ui-fitur-laporan-guest-warga-admin)
6. [Audit & Penyelarasan Halaman Non-Laporan (Seluruh Website)](#6-audit--penyelarasan-halaman-non-laporan-seluruh-website)
7. [Aturan Responsivitas Mobile & Aksesibilitas](#7-aturan-responsivitas-mobile--aksesibilitas)
8. [Checklist File Blade Keseluruhan Website](#8-checklist-file-blade-keseluruhan-website)

---

## 1. Ringkasan Audit UI Keseluruhan Website

Hasil audit terhadap seluruh file di `resources/views/` menunjukkan adanya **dualisme gaya visual** antara halaman yang sudah diperbarui (`welcome.blade.php`, `layouts/app.blade.php`, `informasi-layanan/index.blade.php`, `transportasi/index.blade.php`) dengan halaman lama yang masih memakai gaya ungu-gradien (`#6C3DE6 -> #3B82F6`).

### Temuan Inkonsistensi Utama di Seluruh Website

| # | Masalah UI | File Terdampak | Solusi Standar |
|---|---|---|---|
| 1 | **Gradien ungu/pelangi khas AI** (`from-[#6C3DE6] to-[#3B82F6]`, `from-amber-500 to-purple-600`, `from-blue-600 via-indigo-600 to-purple-600`) | `warga/laporan/cepat.blade.php`, `create.blade.php`, `edit.blade.php`, `index.blade.php`, `show.blade.php`, `admin/dashboard.blade.php`, `admin/verifikasi/antrian.blade.php`, `admin/verifikasi/show.blade.php`, `peta/index.blade.php`, `components/sidebar-link.blade.php`, `layouts/dashboard.blade.php`, `informasi-layanan/index.blade.php` | Ganti seluruhnya ke warna solid **Primary Blue `#0052CC`** (hover `#003E99`) atau **Secondary Amber `#F59E0B`**. |
| 2 | **Focus ring & border aktif masih `#6C3DE6`** (ungu) | `auth/login.blade.php`, `auth/register.blade.php`, `peta/index.blade.php`, `warga/laporan/*`, `layouts/dashboard.blade.php` | Ubah ke `focus:ring-[#0052CC]/30 focus:border-[#0052CC]`. |
| 3 | **Background halaman Login/Register/Cepat** pakai `bg-gradient-to-br from-[#F8F8FF] via-white to-[#EEF2FF]` | `auth/login.blade.php`, `auth/register.blade.php`, `warga/laporan/cepat.blade.php` | Gunakan canvas solid `#F8FAFC` / `#F4F7FE` (`bg-slate-50`). |
| 4 | **Badge Status tidak seragam** (`bg-amber-100`, `bg-purple-100` untuk `diproses`, `bg-red-100`) | `welcome.blade.php`, `warga/laporan/index.blade.php`, `show.blade.php`, `admin/laporan/index.blade.php`, `admin/dashboard.blade.php`, `peta/index.blade.php` | Wajib gunakan komponen tunggal `<x-status-badge :status="..." />` dengan palet resmi. |
| 5 | **Emoji dekoratif berlebihan** (`⚡`, `🚀`, `📋`, `🗑️`, `📊`, `🔍`, `🏛️`, `📌`) di tombol, header card, dan label | Hampir semua halaman dashboard, `peta/index.blade.php`, `transportasi/index.blade.php`, `informasi-layanan/index.blade.php` | Hapus emoji dari tombol CTA, heading, dan metrik; gunakan ikon SVG Heroicons (outline `stroke-width="1.8"`). Emoji hanya diperbolehkan untuk data `$kategori->ikon` dari database jika diperlukan. |
| 6 | **Chart line & avatar gradien** | `admin/dashboard.blade.php` (`borderColor: '#6C3DE6'`), `layouts/dashboard.blade.php`, `profil/edit.blade.php` | Ubah warna chart ke `#0052CC` (`rgba(0,82,204,0.08)`) dan avatar ke solid `bg-[#0052CC]`. |
| 7 | **Font & CSS tidak seragam di Leaflet popup** | `peta/index.blade.php` (`font-family: Inter, sans-serif`) | Samakan dengan font global `DM Sans` dan warna `#0052CC`. |
| 8 | **Tabel tidak responsif di mobile** | `warga/laporan/index.blade.php`, `admin/dashboard.blade.php` | Bungkus tabel dengan `overflow-x-auto` dan sediakan card-list fallback (`md:hidden`) untuk layar HP. |

---

## 2. Design System & Tokens Resmi

Seluruh website KABITA **wajib** mengunci standar visual berikut agar seragam antara halaman Beranda, Login, Peta, Transportasi, Guest, Warga, dan Admin/Dinas.

### 2.1 Tipografi

- **Font Family:** `DM Sans` (Google Fonts, sudah dimuat di `layouts/app.blade.php` dan `layouts/dashboard.blade.php`).
- **Skala Heading:**
  - Page Title (H1 Publik): `text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight`
  - Page Title (H1 Dashboard): `text-lg sm:text-xl font-bold text-slate-900`
  - Section Title (H2): `text-lg sm:text-xl font-bold text-slate-900`
  - Card Title (H3): `text-base font-bold text-slate-900`
  - Label Form: `text-sm font-semibold text-slate-700`
  - Body Text: `text-sm text-slate-600 leading-relaxed`
  - Caption / Meta: `text-xs text-slate-500`

### 2.2 Palet Warna Resmi

| Peran | Kode Hex | Class Tailwind yang Digunakan | Penggunaan |
|---|---|---|---|
| **Primary Blue** | `#0052CC` | `bg-[#0052CC]`, `text-[#0052CC]` | Tombol utama, aksen aktif, link utama, banner hero, avatar |
| **Primary Hover** | `#003E99` | `hover:bg-[#003E99]` | State hover tombol utama |
| **Primary Light** | `#EBF3FF` | `bg-[#EBF3FF]` / `bg-blue-50` | Background subtle menu aktif, badge info, ikon container |
| **Accent / Secondary** | `#F59E0B` | `bg-amber-400` / `bg-amber-500` | Tombol aksi sekunder (Peta Laporan, Lapor Cepat CTA sekunder) |
| **Background Canvas** | `#F8FAFC` / `#F4F7FE` | `bg-[#F8FAFC]` atau `bg-slate-50` | Latar belakang utama halaman & area konten dashboard |
| **Surface / Card** | `#FFFFFF` | `bg-white` | Seluruh card, modal, tabel, navbar, sidebar |
| **Border Halus** | `#F1F5F9` / `#E2E8F0` | `border-slate-100` / `border-slate-200/80` | Garis tepi card, pemisah tabel, divider |
| **Text Primary** | `#0F172A` / `#1E293B` | `text-slate-900` / `text-slate-800` | Judul dan teks utama |
| **Text Secondary** | `#64748B` | `text-slate-500` | Deskripsi, subjudul, metadata |

> **Larangan Keras:**
> - **Jangan gunakan gradasi warna AI** (seperti `bg-gradient-to-r from-[#6C3DE6] to-[#3B82F6]`, `from-purple-500`, `via-indigo-600`). Gunakan warna solid.
> - **Jangan terlalu banyak emoji** di tombol, heading, atau label status. Gunakan ikon SVG minimalis.

### 2.3 Surface, Radius & Shadow

- **Card Utama / Form Container:** `bg-white rounded-2xl border border-slate-100 shadow-sm` (atau `rounded-3xl` untuk container besar / auth card / hero banner).
- **Input Field (Login-Style):** `bg-slate-100` (atau `bg-slate-50` yang berubah ke `focus:bg-white`), tanpa border tebal (`border border-transparent focus:border-[#0052CC]`), `rounded-xl`, `px-4 py-3`, `text-sm`.
- **Tombol Utama:** `rounded-xl` (di dalam form/dashboard) atau `rounded-full` (pill CTA di hero/navbar/auth), `px-5 py-2.5`, `font-semibold text-sm transition-colors`.

### 2.4 Komponen Badge Status (Wajib Konsisten di User, Guest, Peta, & Admin)

| Status DB | Label Tampilan | Class Tailwind Standar |
|---|---|---|
| `pending` | `Menunggu Verifikasi` | `bg-amber-50 text-amber-600 border border-amber-200` |
| `diverifikasi` | `Terverifikasi` | `bg-blue-50 text-blue-600 border border-blue-200` |
| `diproses` | `Sedang Diproses` | `bg-blue-50 text-blue-600 border border-blue-200` |
| `selesai` | `Selesai` | `bg-emerald-50 text-emerald-600 border border-emerald-200` |
| `ditolak` | `Ditolak` | `bg-rose-50 text-rose-600 border border-rose-200` |

> **Catatan:** Status `diverifikasi` dan `diproses` keduanya memakai pill biru lembut (`bg-blue-50 text-blue-600 border-blue-200`) sesuai standar palet sistem. Bentuk badge selalu `inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border`.

### 2.5 Komponen Badge Tingkat Keparahan

| Level | Class Tailwind Standar |
|---|---|
| `rendah` | `bg-emerald-50 text-emerald-600 border border-emerald-200` |
| `sedang` | `bg-amber-50 text-amber-600 border border-amber-200` |
| `tinggi` | `bg-rose-50 text-rose-600 border border-rose-200` |

---

## 3. Standar Komponen UI Blade (`resources/views/components/`)

Agar 100% konsisten di seluruh halaman Warga, Tamu, Admin, dan Publik, buat dan gunakan komponen Blade berikut:

### 3.1 `components/status-badge.blade.php`

```blade
@props(['status'])

@php
$config = match($status) {
    'pending'      => ['class' => 'bg-amber-50 text-amber-600 border-amber-200',     'label' => 'Menunggu Verifikasi'],
    'diverifikasi' => ['class' => 'bg-blue-50 text-blue-600 border-blue-200',        'label' => 'Terverifikasi'],
    'diproses'     => ['class' => 'bg-blue-50 text-blue-600 border-blue-200',        'label' => 'Sedang Diproses'],
    'selesai'      => ['class' => 'bg-emerald-50 text-emerald-600 border-emerald-200','label' => 'Selesai'],
    'ditolak'      => ['class' => 'bg-rose-50 text-rose-600 border-rose-200',        'label' => 'Ditolak'],
    default        => ['class' => 'bg-slate-50 text-slate-600 border-slate-200',     'label' => ucfirst((string) $status)],
};
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border whitespace-nowrap ' . $config['class']]) }}>
    {{ $slot->isEmpty() ? $config['label'] : $slot }}
</span>
```

### 3.2 `components/metric-card.blade.php`

```blade
@props(['label', 'value', 'accent' => 'border-l-[#0052CC]', 'subtext' => null])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl p-4 sm:p-5 border border-slate-100 border-l-4 shadow-sm ' . $accent]) }}>
    <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
    <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">{{ $value }}</p>
    @if($subtext)
        <p class="text-[11px] text-slate-400 mt-1">{{ $subtext }}</p>
    @endif
</div>
```

### 3.3 `components/form-input.blade.php` (Gaya Input Login Modern)

```blade
@props([
    'label',
    'name',
    'type' => 'text',
    'value' => '',
    'placeholder' => '',
    'required' => false,
    'hint' => null,
])

<div>
    <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 mb-1.5">
        {{ $label }}
        @if($required)<span class="text-rose-500">*</span>@endif
    </label>
    <input type="{{ $type }}"
           id="{{ $name }}"
           name="{{ $name }}"
           value="{{ old($name, $value) }}"
           placeholder="{{ $placeholder }}"
           @if($required) required @endif
           {{ $attributes->merge([
               'class' => 'w-full px-4 py-3 rounded-xl text-sm text-slate-800 placeholder-slate-400 transition-all focus:outline-none focus:ring-2 ' .
                   ($errors->has($name)
                       ? 'bg-rose-50/50 border border-rose-300 focus:ring-rose-200 focus:border-rose-500'
                       : 'bg-slate-100 border border-transparent focus:bg-white focus:ring-[#0052CC]/25 focus:border-[#0052CC]')
           ]) }}>
    @if($hint && !$errors->has($name))
        <p class="text-xs text-slate-400 mt-1">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
    @enderror
</div>
```

### 3.4 `components/form-textarea.blade.php`

Struktur identik dengan `form-input`, menggunakan `<textarea rows="4">` dengan `bg-slate-100 focus:bg-white rounded-xl px-4 py-3 text-sm`.

### 3.5 `components/form-select.blade.php`

Struktur identik dengan `form-input`, menggunakan `<select>` dengan `bg-slate-100 focus:bg-white rounded-xl px-4 py-3 text-sm`.

### 3.6 `components/timeline-status.blade.php`

Menampilkan log riwayat perubahan status laporan secara vertikal (kompatibel mobile & desktop):
- Dot biru `#0052CC` untuk event terbaru, dot abu-abu `bg-slate-300` untuk riwayat sebelumnya.
- Garis penghubung `w-0.5 bg-slate-200`.
- Menampilkan `<x-status-badge>`, tanggal/jam WIB, catatan tindak lanjut, dan nama petugas (atau "Sistem").

### 3.7 `components/sidebar-link.blade.php` (Refaktor)

Hapus gradien ungu dan `#6C3DE6`:

```blade
@props(['href', 'label', 'active' => false])
<a href="{{ $href }}"
   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors
          {{ $active ? 'bg-[#EBF3FF] text-[#0052CC] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0052CC]' }}">
    @if(isset($icon))
        <span class="w-5 h-5 flex-shrink-0">{{ $icon }}</span>
    @endif
    <span>{{ $label }}</span>
</a>
```

---

## 4. Standar Layout Utama (`app.blade.php` & `dashboard.blade.php`)

### 4.1 `resources/views/layouts/app.blade.php` (Layout Publik)

1. **Tailwind Config:** Standarkan warna `primary` ke `#0052CC` (`dark: '#003E99'`, `light: '#EBF3FF'`), `secondary` ke `#F59E0B`.
2. **Body Canvas:** Gunakan `bg-[#F8FAFC] text-slate-800` pada halaman konten (atau `bg-white` khusus bagian hero/section beranda).
3. **Navbar Publik (Desktop & Mobile Drawer):**
   - Link menu: `Beranda`, `Peta Laporan`, `Lacak Laporan` (**BARU**, arahkan ke `route('guest.laporan.lacak')`), `Transportasi`, `Informasi Layanan`.
   - Tombol kanan: `Lapor Cepat` (`bg-[#EBF3FF] text-[#0052CC] hover:bg-blue-100`) mengarah ke `route('guest.laporan.create')` (bisa diklik semua pengunjung tanpa login!).
   - Di mobile drawer (`#app-sidebar`), tambahkan tombol `Lapor Cepat` dan `Lacak Laporan` agar mudah dijangkau dari HP.

### 4.2 `resources/views/layouts/dashboard.blade.php` (Layout Warga & Admin/Dinas)

1. **Body Canvas:** `bg-[#F4F7FE]` atau `bg-[#F8FAFC]`.
2. **Tailwind Config:** Samakan dengan `app.blade.php` (`primary: '#0052CC'`, `secondary: '#F59E0B'`).
3. **Hapus Semua Warna Ungu (`#6C3DE6`):**
   - Sidebar active link: `bg-[#EBF3FF] text-[#0052CC]`.
   - Avatar user di topbar & sidebar footer: `bg-[#0052CC]` solid (hapus `bg-gradient-to-br from-[#6C3DE6] to-[#3B82F6]`).
   - Tombol toggle sidebar & notifikasi hover: `hover:text-[#0052CC]`.
   - Dropdown profil: hapus emoji `👤`, `🔔`, `📊`, `📋`, `🏠` — ganti dengan SVG icon `w-4 h-4 text-slate-400` atau teks bersih.
   - Info instansi dinas di sidebar: `bg-[#EBF3FF] border-blue-200 text-[#0052CC]` tanpa emoji `🏛️`.

---

## 5. Blueprint UI Fitur Laporan (Guest, Warga, Admin)

### 5.1 Sisi Publik / Guest (Tanpa Login)

1. **Form Lapor Cepat Publik (`/lapor` — `guest/laporan/form.blade.php`):**
   - Menggunakan `layouts.app` dengan latar `bg-[#F8FAFC]`.
   - Card putih `bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8`.
   - Susunan field (vertikal rapi, mobile-friendly):
     1. **Kategori Masalah**: Grid chip `grid-cols-2 sm:grid-cols-3 gap-2.5`. Chip terpilih memakai `border-[#0052CC] bg-[#EBF3FF] text-[#0052CC]` + info dinas terkait dalam banner biru lembut.
     2. **Judul Laporan**: `<x-form-input>` (opsional/otomatis jika dikosongkan, atau wajib diisi singkat).
     3. **Deskripsi Kejadian**: `<x-form-textarea>`.
     4. **Wilayah (Kecamatan/Desa) & Alamat Detail**: `<x-form-select>` Kecamatan + `<x-form-input>` patokan alamat.
     5. **Titik Lokasi (Peta Leaflet + Tombol Deteksi GPS)**: Tinggi peta `h-[220px] sm:h-[260px] rounded-2xl`. Tombol GPS `bg-[#EBF3FF] text-[#0052CC]`.
     6. **Upload Foto Bukti**: Dropzone `border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50`, preview gambar langsung setelah dipilih.
     7. **Tingkat Keparahan**: 3 pill radio button (`Rendah`, `Sedang`, `Mendesak`) tanpa emoji.
     8. **Identitas Pelapor (Opsional)**: Section terpisah dengan divider halus (`Nama Pelapor`, `No. HP / Email`) agar petugas dapat menghubungi pelapor tamu jika diperlukan.
     9. **Tombol Submit**: `w-full py-3.5 rounded-xl bg-[#0052CC] hover:bg-[#003E99] text-white font-semibold`.
2. **Halaman Konfirmasi & Kode Tiket (`/lapor/konfirmasi/{kode}` — `guest/laporan/konfirmasi.blade.php`):**
   - Card tengah `max-w-lg mx-auto bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8 text-center`.
   - Ikon centang SVG dalam lingkaran `bg-emerald-50 text-emerald-600`.
   - Box Kode Tiket besar (`bg-[#F8FAFC] border border-slate-200 rounded-2xl p-4`) menampilkan kode `KBT-2026XXXX` dengan font monospace tebal dan tombol **Salin Kode** (JS clipboard).
   - Ringkasan singkat laporan (Kategori, Wilayah, Status `<x-status-badge status="pending" />`).
   - 2 Tombol CTA: `Lacak Status Laporan` (`bg-[#0052CC] text-white`) dan `Kembali ke Beranda` (`border border-slate-200 text-slate-700`).
3. **Halaman Lacak Status Publik (`/lacak` — `guest/laporan/lacak.blade.php`):**
   - Bar pencarian tiket di bagian atas (input `bg-slate-100 rounded-xl` + tombol `Lacak` `bg-[#0052CC]`, stack vertikal di HP, horizontal di tablet/desktop).
   - Jika tiket ditemukan: tampilkan Card Status Utama (`<x-status-badge>`, judul, kategori, wilayah, foto bukti awal, peta lokasi mini), Card Tindak Lanjut & Foto Bukti Selesai (jika sudah ditangani), serta Card Timeline `<x-timeline-status>`.
   - Jika tiket tidak ditemukan: empty/error state rapi dengan instruksi cek ulang kode tiket.

### 5.2 Sisi Warga Terdaftar (`layouts.dashboard`)

1. **Halaman Laporan Saya (`warga/laporan/index.blade.php`):**
   - **Baris Metrik Pribadi:** `grid-cols-2 lg:grid-cols-4 gap-4` menggunakan `<x-metric-card>` (Total Laporan, Menunggu Verifikasi, Sedang Diproses, Selesai).
   - **Header & Filter Status:** Filter pill/tab status (`Semua`, `Menunggu`, `Terverifikasi`, `Diproses`, `Selesai`, `Ditolak`) yang scrollable horizontal di HP (`overflow-x-auto`), plus tombol `+ Buat Laporan` (`bg-[#0052CC]`) dan `Lapor Cepat` (`bg-amber-400 text-slate-900`).
   - **Daftar Laporan:** Tampilan tabel bersih di desktop (`hidden md:block`) dan **tampilan Card List di mobile** (`md:hidden`) sehingga tidak terpotong di HP. Setiap item menampilkan Kode Tiket, Judul, Kategori, Wilayah, `<x-status-badge>`, dan tombol Aksi (`Detail`, `Edit`/`Hapus` hanya jika status `pending`).
2. **Halaman Detail Laporan Warga (`warga/laporan/show.blade.php`):**
   - Layout `max-w-4xl` dengan 2 card utama atau grid responsif:
     - Card Detail: Kode Tiket, `<x-status-badge>`, foto bukti awal, deskripsi, detail lokasi + mini map Leaflet.
     - Card Tindak Lanjut & Bukti Selesai: Catatan dinas dan **foto bukti penyelesaian** (jika ada).
     - Card Timeline Riwayat Status: `<x-timeline-status :logs="$laporan->statusLogs" />`.
     - Tombol Edit & Hapus hanya dirender jika `$laporan->status === 'pending'`.
3. **Halaman Buat & Edit Laporan (`create.blade.php` & `edit.blade.php`):**
   - Gunakan komponen `<x-form-input>`, `<x-form-select>`, `<x-form-textarea>`.
   - Hilangkan seluruh warna `#6C3DE6` dan modal peringatan/konfirmasi bergaya gradien oranye/ungu; gunakan `#0052CC`.

### 5.3 Sisi Admin & Instansi Pemerintah (`layouts.dashboard`)

1. **Halaman Kelola Laporan Masuk / Inbox (`admin/laporan/index.blade.php`):**
   - **Baris Metrik:** 5 kartu metrik (`grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4`) untuk Total, Menunggu, Terverifikasi, Diproses, Selesai.
   - **Panel Filter Multi-Kriteria:** `bg-white rounded-2xl border border-slate-100 shadow-sm p-5`. Input pencarian (Judul / Kode Tiket), Status, Kategori, Wilayah, dan **Tipe Pelapor** (`Semua`, `Warga Terdaftar`, `Tamu / Guest`). Semua input memakai gaya `bg-slate-100 rounded-xl`.
   - **Tabel / Card List Modern:** Desktop tabel + mobile card list. Kolom pelapor membedakan dengan jelas badge kecil `Warga` vs `Tamu`. Status memakai `<x-status-badge>`.
2. **Halaman Detail & Tindak Lanjut Admin (`admin/verifikasi/show.blade.php`):**
   - Grid 2 kolom di desktop (`lg:grid-cols-12`, 7 kolom detail laporan + 5 kolom panel aksi & timeline), stack 1 kolom di HP.
   - **Kolom Kiri:** Foto bukti awal, detail pelapor (menangani akun terdaftar maupun tamu + kontak opsional), deskripsi, peta koordinat, serta Foto Bukti Penyelesaian (jika sudah selesai).
   - **Kolom Kanan:**
     - **Panel Verifikasi / Update Status:** Select status (`pending`, `diverifikasi`, `diproses`, `selesai`, `ditolak`), textarea catatan tindak lanjut / alasan penolakan (wajib muncul & required jika pilih `ditolak`), dan **input upload Foto Bukti Penyelesaian** (ditampilkan saat memilih `selesai`). Tombol simpan `bg-[#0052CC] hover:bg-[#003E99]`.
     - **Panel Audit Trail:** `<x-timeline-status :logs="$laporan->statusLogs" />`.
3. **Antrian Verifikasi (`admin/verifikasi/antrian.blade.php`) & Dashboard (`admin/dashboard.blade.php`):**
   - Ganti tombol `Review` dari gradien ungu ke `bg-[#0052CC]`.
   - Ganti chart line color di `dashboard.blade.php` ke `#0052CC` dan hapus gradien pada stat cards.

---

## 6. Audit & Penyelarasan Halaman Non-Laporan (Seluruh Website)

Karena UI harus seragam di **keseluruhan website**, berikut perbaikan yang diperlukan di halaman di luar modul laporan:

| File | Kondisi Saat Ini | Penyesuaian UI yang Diperlukan |
|---|---|---|
| `resources/views/welcome.blade.php` | Sudah memakai `#0052CC` dan gaya JAKI. Masih ada badge status manual yang memakai `bg-amber-100` / `bg-blue-100`. | Gunakan `<x-status-badge>` pada card laporan terbaru; arahkan tombol `+ Lapor Masalah Warga` ke `route('guest.laporan.create')`; tambahkan akses cepat ke `Lacak Laporan`. |
| `resources/views/auth/login.blade.php` | Background masih gradien `#F8F8FF -> #EEF2FF`. Focus ring input masih `#6C3DE6` (ungu). | Ubah background ke `bg-[#F8FAFC]`, input ke `bg-slate-100 focus:bg-white focus:ring-[#0052CC]/25 focus:border-[#0052CC]`, dan samakan biru `#0052CC`. |
| `resources/views/auth/register.blade.php` | Sama seperti `login.blade.php`, masih ada `#6C3DE6` dan gradien background. | Samakan persis dengan `login.blade.php` (canvas `#F8FAFC`, fokus biru `#0052CC`). |
| `resources/views/peta/index.blade.php` & `peta/show.blade.php` | Tombol filter dan popup marker masih memakai gradien ungu `#6C3DE6 -> #3B82F6`. Masih ada emoji berlebih (`⚡`, `💡`, `💬`). | Ganti seluruh warna ungu ke `#0052CC`, tombol Lapor Cepat ke `route('guest.laporan.create')` dengan `bg-amber-400 text-slate-900`, dan samakan badge popup dengan palet standar. |
| `resources/views/transportasi/index.blade.php` & `show.blade.php` | Header sudah bagus (`bg-[#EEF5FF]`). Stat card masih memakai emoji besar (`🚍`, `✅`, `⚠️`, `🛠️`) dan fokus ring `ring-primary`. | Ganti emoji di stat card dengan ikon SVG dalam kotak `bg-[#EBF3FF] text-[#0052CC]` (atau warna semantik lembut) dan input ke `bg-slate-100 rounded-xl`. |
| `resources/views/informasi-layanan/index.blade.php` | Header sudah serasi. Tombol bawah masih `bg-gradient-to-r from-primary to-secondary` dan ada emoji di card header (`📢`, `🏷️`, `🚌`). | Ganti tombol bawah ke solid `bg-[#0052CC]`, ganti emoji header dengan SVG icon, dan perbarui teks alur langkah 1 agar mencerminkan bahwa warga/tamu bisa **Lapor Cepat tanpa login**. |
| `resources/views/profil/edit.blade.php` | Avatar memakai `bg-gradient-to-tr from-primary to-secondary`, badge admin memakai `bg-purple-100`. | Ubah avatar ke solid `bg-[#0052CC]`, input ke `bg-slate-100 rounded-xl`. |
| `resources/views/notifikasi/index.blade.php` | Background unread pakai `bg-indigo-50/40`, ikon bel pakai emoji `🔔` & `📭`. | Ubah unread highlight ke `bg-[#EBF3FF]/60`, ganti emoji dengan SVG icon. |
| `resources/views/admin/users/*`, `admin/kategori/*`, `admin/wilayah/*`, `admin/transportasi/*`, `admin/lokasi/*` | Sebagian masih menggunakan border tebal/warna abu-abu lama atau tombol non-standar. | Pastikan seluruh input memakai gaya `bg-slate-100 rounded-xl`, card memakai `bg-white rounded-2xl border-slate-100 shadow-sm`, dan tombol utama memakai `bg-[#0052CC]`. |

---

## 7. Aturan Responsivitas Mobile & Aksesibilitas

1. **Mobile-First Spacing & Container:**
   - Padding halaman publik: `px-4 sm:px-6 lg:px-8`.
   - Padding card di HP: `p-4 sm:p-6` (jangan `p-8` di layar kecil agar ruang konten lega).
   - Ukuran teks judul di HP tidak berlebihan: `text-xl sm:text-2xl` atau `text-2xl sm:text-3xl`.
2. **Tabel vs Card di Layar HP (`< 768px`):**
   - Semua daftar data (Laporan Saya, Kelola Laporan Admin, Antrian Verifikasi) **wajib** memiliki layout Card View untuk mobile (`block md:hidden`) dan Table View untuk desktop (`hidden md:block`).
3. **Target Sentuh (Touch Target):**
   - Tombol, chip kategori, dan link aksi di HP minimal tinggi `40px` (`py-2.5` atau `py-3`) agar nyaman ditekan jari.
4. **Peta Interaktif (Leaflet):**
   - Tinggi peta di HP dibatasi (`h-[220px] sm:h-[280px]`) agar tidak memenuhi seluruh layar sehingga user tetap bisa scroll halaman dengan mudah.
5. **Kontras & Fokus:**
   - Seluruh input dan tombol mempertahankan `focus:ring-2 focus:ring-[#0052CC]/25` untuk navigasi keyboard.

---

## 8. Checklist File Blade Keseluruhan Website

### 8.1 Komponen Baru (`resources/views/components/`)
- [ ] `status-badge.blade.php`
- [ ] `metric-card.blade.php`
- [ ] `form-input.blade.php`
- [ ] `form-textarea.blade.php`
- [ ] `form-select.blade.php`
- [ ] `timeline-status.blade.php`

### 8.2 Halaman Baru (Guest / Publik)
- [ ] `resources/views/guest/laporan/form.blade.php`
- [ ] `resources/views/guest/laporan/konfirmasi.blade.php`
- [ ] `resources/views/guest/laporan/lacak.blade.php`

### 8.3 Refaktor Layout & Komponen Existing
- [ ] `resources/views/layouts/app.blade.php`
- [ ] `resources/views/layouts/dashboard.blade.php`
- [ ] `resources/views/components/sidebar-link.blade.php`

### 8.4 Refaktor Halaman Publik & Auth
- [ ] `resources/views/welcome.blade.php`
- [ ] `resources/views/auth/login.blade.php`
- [ ] `resources/views/auth/register.blade.php`
- [ ] `resources/views/peta/index.blade.php`
- [ ] `resources/views/peta/show.blade.php`
- [ ] `resources/views/transportasi/index.blade.php`
- [ ] `resources/views/transportasi/show.blade.php`
- [ ] `resources/views/informasi-layanan/index.blade.php`

### 8.5 Refaktor Halaman Warga
- [ ] `resources/views/warga/laporan/index.blade.php`
- [ ] `resources/views/warga/laporan/show.blade.php`
- [ ] `resources/views/warga/laporan/create.blade.php`
- [ ] `resources/views/warga/laporan/edit.blade.php`
- [ ] `resources/views/warga/laporan/cepat.blade.php`
- [ ] `resources/views/profil/edit.blade.php`
- [ ] `resources/views/notifikasi/index.blade.php`

### 8.6 Refaktor Halaman Admin & Dinas
- [ ] `resources/views/admin/dashboard.blade.php`
- [ ] `resources/views/admin/laporan/index.blade.php`
- [ ] `resources/views/admin/verifikasi/show.blade.php`
- [ ] `resources/views/admin/verifikasi/antrian.blade.php`
- [ ] `resources/views/admin/verifikasi/riwayat.blade.php`
- [ ] `resources/views/admin/verifikasi/permohonan-hapus.blade.php`
- [ ] `resources/views/admin/users/*`, `kategori/*`, `wilayah/*`, `transportasi/*`, `lokasi/*` (penyelarasan input & tombol)
