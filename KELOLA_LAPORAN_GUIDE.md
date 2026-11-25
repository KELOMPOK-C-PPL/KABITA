# KELOLA LAPORAN GUIDE — Dokumentasi Teknis Backend & Arsitektur Fitur Laporan

> **Proyek:** KABITA — Kabupaten Bandung Informasi Transformasi dan Aspirasi  
> **Fokus Sprint:** Fitur Mengelola Laporan End-to-End (Guest/Publik, Warga Terdaftar, Admin & Instansi Dinas)  
> **Tanggal Audit:** 25 November 2026  
> **Catatan UI:** Seluruh spesifikasi desain, palet warna, komponen Blade, dan layout antarmuka dipisahkan ke dokumen **[KABITA_UI_GUIDE.md](KABITA_UI_GUIDE.md)**.

---

## Daftar Isi

1. [Audit Kondisi Backend Saat Ini](#1-audit-kondisi-backend-saat-ini)
2. [Perubahan Aturan Bisnis ("Lapor Cepat" Tanpa Login)](#2-perubahan-aturan-bisnis-lapor-cepat-tanpa-login)
3. [Perubahan Skema Database & Migration](#3-perubahan-skema-database--migration)
4. [Perubahan Routing (`routes/web.php`)](#4-perubahan-routing-routeswebphp)
5. [Spesifikasi Model & Policy](#5-spesifikasi-model--policy)
6. [Spesifikasi Controller & Validasi (3 Sisi Pengguna)](#6-spesifikasi-controller--validasi-3-sisi-pengguna)
7. [Checklist Implementasi Backend & Pengujian](#7-checklist-implementasi-backend--pengujian)

---

## 1. Audit Kondisi Backend Saat Ini

### 1.1 File yang Sudah Ada & Fungsional

| Kategori | File | Kondisi Saat Ini & Gap yang Ditemukan |
|---|---|---|
| **Routing** | `routes/web.php` | Route `warga.laporan.cepat` dan `warga.laporan.store-cepat` (baris 74–75) masih berada di dalam middleware `['auth', 'role:warga']`. Belum ada route publik `/lapor` dan `/lacak` untuk Guest. |
| **Controller Warga** | `app/Http/Controllers/Warga/LaporanController.php` | `index()`, `create()`, `store()`, `cepat()`, `storeCepat()`, `show()`, `edit()`, `update()`, `destroy()`, `ajukanHapus()`, `batalHapus()` sudah berfungsi. **Gap:** belum ada generate `kode_tiket`, `index()` belum mengirim ringkasan statistik pribadi dan belum mendukung filter `?status=`, `create/store` belum ada field `alamat_detail`. |
| **Controller Admin** | `app/Http/Controllers/Admin/DashboardController.php` | `kelolaLaporan()` (baris 76–111) sudah mendukung filter `q`, `status`, `kategori_id`, `wilayah`, serta scoping otomatis untuk role `dinas`. **Gap:** belum ada filter tipe pelapor (`Warga`/`Tamu`), pencarian `q` belum mencari `kode_tiket`, belum mengirim ringkasan metrik status ke view, dan `show()` belum me-load audit trail. |
| **Controller Verifikasi** | `app/Http/Controllers/Admin/VerifikasiController.php` | `approve()`, `reject()`, `updateStatus()`, `approveDelete()`, `rejectDelete()` sudah ada. **Gap Kritis:** (1) `Notifikasi::create(['user_id' => $laporan->user_id, ...])` akan **error SQL** jika `$laporan->user_id` bernilai `null` (laporan Guest). (2) Belum ada upload `foto_penyelesaian` saat status diubah ke `selesai`. (3) Belum mencatat multi-entry riwayat perubahan status (audit trail). (4) Pada `updateStatus()`, jika status = `ditolak`, catatan/alasan penolakan belum divalidasi `required`. |
| **Model** | `app/Models/Laporan.php` | Relasi `user`, `kategori`, `komentars`, `notifikasis`, `verifikasi` sudah ada. **Gap:** belum ada kolom `kode_tiket`, `nama_pelapor`, `kontak_pelapor`, `alamat_detail`, `foto_penyelesaian` di `$fillable`; belum ada relasi `statusLogs()`; `getBadgeColorAttribute()` masih mengembalikan nama warna mentah (`yellow`, `purple`, `red`). |
| **Model** | `app/Models/Verifikasi.php` | Hanya menyimpan 1 record terbaru per laporan (`hasOne`). Tidak cukup untuk histori audit trail multi-tahap (`pending -> diverifikasi -> diproses -> selesai`). |
| **Policy** | `app/Policies/LaporanPolicy.php` | `update()` dan `delete()` sudah tepat membatasi hanya jika `$laporan->status === 'pending'`. **Gap:** `view()` saat ini hanya cek `$user->isAdmin()`, belum mengizinkan `$user->isDinas()`. |
| **Migrations** | `database/migrations/2024_01_01_100003_create_laporans_table.php` & lanjutannya | `user_id` saat ini `NOT NULL` dengan `onDelete('cascade')`. Belum ada kolom `kode_tiket`, `nama_pelapor`, `kontak_pelapor`, `alamat_detail`, `foto_penyelesaian`. Belum ada tabel `laporan_status_logs`. |

### 1.2 File Backend yang Belum Ada (Harus Dibuat)

1. `app/Http/Controllers/GuestLaporanController.php` — menangani form Lapor Cepat tanpa login, konfirmasi tiket, dan halaman publik Lacak Laporan.
2. `app/Models/LaporanStatusLog.php` — model untuk tabel audit trail perubahan status laporan.
3. `database/migrations/2026_11_25_100000_add_guest_and_ticket_fields_to_laporans_table.php` — membuat `user_id` nullable dan menambah kolom tiket, identitas tamu, alamat detail, serta foto penyelesaian.
4. `database/migrations/2026_11_25_100001_create_laporan_status_logs_table.php` — tabel riwayat perubahan status laporan.

---

## 2. Perubahan Aturan Bisnis ("Lapor Cepat" Tanpa Login)

1. **Akses Terbuka untuk Pengunjung Umum (Guest):**
   - Tombol **Lapor Cepat** di navbar dan **+ Lapor Masalah Warga** di beranda diarahkan ke route publik `/lapor` (`guest.laporan.create`), bukan ke `/login` atau `/warga/laporan/cepat`.
   - Jika pengguna sudah login sebagai warga, mereka tetap bisa memakai `/lapor` (jika memilih, `user_id` bisa otomatis terisi atau tetap diarahkan ke `warga.laporan.create` / `warga.laporan.cepat`).
2. **Kode Tiket Unik Otomatis:**
   - Setiap laporan baru (baik dari Guest maupun Warga terdaftar) otomatis mendapatkan `kode_tiket` unik berformat `KBT-2026XXXX` (tahun berjalan + 4 karakter alfanumerik huruf besar/angka yang dijamin unik).
3. **Identitas Pelapor Tamu (Opsional):**
   - Jika dikirim oleh Guest, `user_id` bernilai `null`.
   - Pelapor tamu dapat mengisi `nama_pelapor` dan `kontak_pelapor` (No. HP / WhatsApp / Email) secara opsional agar petugas dapat menghubungi bila perlu klarifikasi lokasi.
4. **Lacak Status Laporan Publik:**
   - Pengunjung dapat membuka `/lacak` dan memasukkan `kode_tiket` untuk melihat status terkini, deskripsi, foto bukti awal, timeline riwayat perubahan status, catatan tindak lanjut dinas, serta foto bukti penyelesaian (jika selesai).
   - **Privasi:** Halaman lacak publik **tidak boleh** menampilkan `kontak_pelapor` secara terbuka.

---

## 3. Perubahan Skema Database & Migration

### 3.1 Migration 1: `add_guest_and_ticket_fields_to_laporans_table`

```php
// database/migrations/2026_11_25_100000_add_guest_and_ticket_fields_to_laporans_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ubah user_id menjadi nullable (kompatibel MySQL & SQLite)
        if (DB::connection()->getDriverName() === 'mysql') {
            Schema::table('laporans', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
            Schema::table('laporans', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        } else {
            // Untuk SQLite (umumnya dipakai di PHPUnit testing)
            Schema::table('laporans', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }

        // 2. Tambah kolom tiket, tamu, alamat detail, & foto penyelesaian
        Schema::table('laporans', function (Blueprint $table) {
            if (!Schema::hasColumn('laporans', 'kode_tiket')) {
                $table->string('kode_tiket', 20)->unique()->nullable()->after('id');
            }
            if (!Schema::hasColumn('laporans', 'nama_pelapor')) {
                $table->string('nama_pelapor', 100)->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('laporans', 'kontak_pelapor')) {
                $table->string('kontak_pelapor', 100)->nullable()->after('nama_pelapor');
            }
            if (!Schema::hasColumn('laporans', 'alamat_detail')) {
                $table->string('alamat_detail', 255)->nullable()->after('wilayah');
            }
            if (!Schema::hasColumn('laporans', 'foto_penyelesaian')) {
                $table->string('foto_penyelesaian')->nullable()->after('tindak_lanjut');
            }
        });
    }

    public function down(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->dropColumn([
                'kode_tiket',
                'nama_pelapor',
                'kontak_pelapor',
                'alamat_detail',
                'foto_penyelesaian',
            ]);
        });
    }
};
```

> **Catatan Penting:** Pastikan `laravel` SQLite test suite (`ProposalFunctionalRequirementsTest.php`, `DashboardUtamaTest.php`) tetap berjalan lancar dengan perubahan `nullable()` pada `user_id`.

### 3.2 Migration 2: `create_laporan_status_logs_table` (Audit Trail)

```php
// database/migrations/2026_11_25_100001_create_laporan_status_logs_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->onDelete('cascade');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_dari', 30)->nullable();
            $table->string('status_ke', 30);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['laporan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_status_logs');
    }
};
```

---

## 4. Perubahan Routing (`routes/web.php`)

Tambahkan blok route publik untuk Guest Lapor Cepat dan Lacak Tiket di bagian **1. Publik / Pengunjung**:

```php
use App\Http\Controllers\GuestLaporanController;

// Lapor Cepat Tanpa Login & Lacak Status Publik
Route::get('/lapor', [GuestLaporanController::class, 'create'])->name('guest.laporan.create');
Route::post('/lapor', [GuestLaporanController::class, 'store'])
    ->middleware('throttle:10,1') // Proteksi spam dari guest
    ->name('guest.laporan.store');
Route::get('/lapor/konfirmasi/{kode_tiket}', [GuestLaporanController::class, 'konfirmasi'])
    ->name('guest.laporan.konfirmasi');

Route::get('/lacak', [GuestLaporanController::class, 'lacakForm'])->name('guest.laporan.lacak');
Route::get('/lacak/{kode_tiket}', [GuestLaporanController::class, 'lacakHasil'])->name('guest.laporan.lacak.hasil');
```

### Peta Route Lengkap Fitur Laporan

| Aktor | Method & URI | Route Name | Controller@Method |
|---|---|---|---|
| **Guest / Publik** | `GET /lapor` | `guest.laporan.create` | `GuestLaporanController@create` |
| **Guest / Publik** | `POST /lapor` | `guest.laporan.store` | `GuestLaporanController@store` |
| **Guest / Publik** | `GET /lapor/konfirmasi/{kode_tiket}` | `guest.laporan.konfirmasi` | `GuestLaporanController@konfirmasi` |
| **Guest / Publik** | `GET /lacak` | `guest.laporan.lacak` | `GuestLaporanController@lacakForm` |
| **Guest / Publik** | `GET /lacak/{kode_tiket}` | `guest.laporan.lacak.hasil` | `GuestLaporanController@lacakHasil` |
| **Warga (Auth)** | `GET /warga/laporan` | `warga.laporan.index` | `Warga\LaporanController@index` |
| **Warga (Auth)** | `GET /warga/laporan/create` | `warga.laporan.create` | `Warga\LaporanController@create` |
| **Warga (Auth)** | `POST /warga/laporan` | `warga.laporan.store` | `Warga\LaporanController@store` |
| **Warga (Auth)** | `GET /warga/laporan/cepat` | `warga.laporan.cepat` | `Warga\LaporanController@cepat` |
| **Warga (Auth)** | `POST /warga/laporan/cepat` | `warga.laporan.store-cepat` | `Warga\LaporanController@storeCepat` |
| **Warga (Auth)** | `GET /warga/laporan/{laporan}` | `warga.laporan.show` | `Warga\LaporanController@show` |
| **Warga (Auth)** | `GET /warga/laporan/{laporan}/edit` | `warga.laporan.edit` | `Warga\LaporanController@edit` |
| **Warga (Auth)** | `PUT /warga/laporan/{laporan}` | `warga.laporan.update` | `Warga\LaporanController@update` |
| **Warga (Auth)** | `DELETE /warga/laporan/{laporan}` | `warga.laporan.destroy` | `Warga\LaporanController@destroy` |
| **Admin / Dinas** | `GET /admin/semua-laporan` | `admin.laporan.index` | `Admin\DashboardController@kelolaLaporan` |
| **Admin / Dinas** | `GET /admin/laporan/{laporan}` | `admin.laporan.show` | `Admin\DashboardController@show` |
| **Admin / Dinas** | `PUT /admin/laporan/{laporan}/update-status` | `admin.laporan.update-status` | `Admin\VerifikasiController@updateStatus` |
| **Admin / Dinas** | `POST /admin/laporan/{laporan}/approve` | `admin.laporan.approve` | `Admin\VerifikasiController@approve` |
| **Admin / Dinas** | `POST /admin/laporan/{laporan}/reject` | `admin.laporan.reject` | `Admin\VerifikasiController@reject` |

---

## 5. Spesifikasi Model & Policy

### 5.1 `app/Models/Laporan.php`

Tambahkan ke `$fillable`:
```php
'kode_tiket',
'nama_pelapor',
'kontak_pelapor',
'alamat_detail',
'foto_penyelesaian',
```

Tambahkan relasi & helper:
```php
public function statusLogs()
{
    return $this->hasMany(LaporanStatusLog::class)->latest();
}

public function isGuestReport(): bool
{
    return is_null($this->user_id);
}

public function getNamaPelaporDisplayAttribute(): string
{
    if ($this->user_id && $this->user) {
        return $this->user->name;
    }
    return $this->nama_pelapor ?: 'Warga (Tamu)';
}

public static function generateKodeTiket(): string
{
    do {
        $kode = 'KBT-' . date('Y') . strtoupper(\Illuminate\Support\Str::random(4));
    } while (self::where('kode_tiket', $kode)->exists());

    return $kode;
}
```

### 5.2 `app/Models/LaporanStatusLog.php` (BARU)

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanStatusLog extends Model
{
    protected $fillable = [
        'laporan_id',
        'changed_by',
        'status_dari',
        'status_ke',
        'catatan',
    ];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class);
    }

    public function changedByUser()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
```

### 5.3 `app/Policies/LaporanPolicy.php`

Perbarui `view()` agar role `dinas` juga diizinkan melihat laporan:

```php
public function view(User $user, Laporan $laporan): bool
{
    return $user->id === $laporan->user_id || $user->isAdminOrDinas();
}
```

> `update()` dan `delete()` tetap `return $user->id === $laporan->user_id && $laporan->status === 'pending';`.

---

## 6. Spesifikasi Controller & Validasi (3 Sisi Pengguna)

### 6.1 Sisi Publik / Guest (`app/Http/Controllers/GuestLaporanController.php` — BARU)

| Method | Perilaku & Logika |
|---|---|
| `create(Request $request)` | Ambil `Kategori::all()`, daftar kecamatan (`Wilayah::pluck('nama')` digabung `DEFAULT_KECAMATAN`), serta `initLat` / `initLng` dari query string (default `-6.9175`, `107.6191`). Return view `guest.laporan.form`. |
| `store(Request $request)` | Validasi field, upload `foto` ke `storage/app/public/fotos`, generate `kode_tiket` via `Laporan::generateKodeTiket()`, simpan ke `laporans` dengan `user_id = Auth::id()` (null jika guest, atau ID user jika kebetulan sedang login), buat log awal di `laporan_status_logs` (`status_dari = null`, `status_ke = 'pending'`, `catatan = 'Laporan diterima sistem'`), lalu redirect ke `guest.laporan.konfirmasi`. |
| `konfirmasi(string $kode_tiket)` | Cari `Laporan::with('kategori')->where('kode_tiket', $kode_tiket)->firstOrFail()`. Return view `guest.laporan.konfirmasi`. |
| `lacakForm(Request $request)` | Jika ada query `?kode=KBT-...`, langsung redirect ke `route('guest.laporan.lacak.hasil', trim($request->kode))`. Jika tidak, tampilkan view `guest.laporan.lacak` (mode pencarian). |
| `lacakHasil(string $kode_tiket)` | Cari `Laporan::with(['kategori', 'statusLogs.changedByUser', 'verifikasi'])->where('kode_tiket', strtoupper(trim($kode_tiket)))->first()`. Jika tidak ditemukan, kembalikan ke `guest.laporan.lacak` dengan error `'Kode tiket tidak ditemukan. Periksa kembali kode tiket Anda.'`. Jika ditemukan, tampilkan view `guest.laporan.lacak` beserta detail laporan. |

**Aturan Validasi `GuestLaporanController@store`:**

```php
$validated = $request->validate([
    'judul'             => 'nullable|string|min:5|max:255',
    'kategori_id'       => 'required|exists:kategoris,id',
    'deskripsi'         => 'required|string|min:10|max:2000',
    'wilayah'           => 'required|string|max:100',
    'alamat_detail'     => 'nullable|string|max:255',
    'latitude'          => 'required|numeric|between:-90,90',
    'longitude'         => 'required|numeric|between:-180,180',
    'foto'              => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
    'tingkat_keparahan' => 'nullable|in:rendah,sedang,tinggi',
    'nama_pelapor'      => 'nullable|string|max:100',
    'kontak_pelapor'    => 'nullable|string|max:100',
]);
```

### 6.2 Sisi Warga Terdaftar (`app/Http/Controllers/Warga/LaporanController.php`)

1. **`index(Request $request)`:**
   - Hitung statistik pribadi milik `Auth::id()` (dalam 1 query agregasi atau 4 query ringan):
     ```php
     $base = Laporan::where('user_id', Auth::id());
     $stats = [
         'total'    => (clone $base)->count(),
         'pending'  => (clone $base)->where('status', 'pending')->count(),
         'proses'   => (clone $base)->whereIn('status', ['diverifikasi', 'diproses'])->count(),
         'selesai'  => (clone $base)->where('status', 'selesai')->count(),
         'ditolak'  => (clone $base)->where('status', 'ditolak')->count(),
     ];
     ```
   - Terapkan filter `$request->status` jika diisi (`pending`, `diverifikasi`, `diproses`, `selesai`, `ditolak`).
   - Return view dengan `compact('laporans', 'stats')`.
2. **`store()` & `storeCepat()`:**
   - Isi `'kode_tiket' => Laporan::generateKodeTiket()`.
   - Simpan `'alamat_detail' => $request->alamat_detail` (untuk `store()`).
   - Catat log status awal di `LaporanStatusLog`.
3. **`show(Laporan $laporan)`:**
   - Tambahkan `'statusLogs.changedByUser'` pada `$laporan->load([...])`.
4. **`edit()` / `update()` / `destroy()`:**
   - Tetap diproteksi `Gate::authorize('update', $laporan)` & `Gate::authorize('delete', $laporan)` (hanya diizinkan saat `status === 'pending'`).

### 6.3 Sisi Admin & Instansi Pemerintah

#### `app/Http/Controllers/Admin/DashboardController.php`

1. **`kelolaLaporan(Request $request)`:**
   - **Pencarian (`q`):** Tambahkan `->orWhere('kode_tiket', 'like', "%{$q}%")` dan `->orWhere('nama_pelapor', 'like', "%{$q}%")`.
   - **Filter Tipe Pelapor (`tipe_pelapor`):**
     ```php
     if ($request->filled('tipe_pelapor')) {
         if ($request->tipe_pelapor === 'tamu') {
             $query->whereNull('user_id');
         } elseif ($request->tipe_pelapor === 'warga') {
             $query->whereNotNull('user_id');
         }
     }
     ```
   - **Metrik Inbox:** Kirim `$metrik` (total, pending, diverifikasi, diproses, selesai, ditolak) sesuai scope admin/dinas agar tampil di bagian atas halaman Inbox.
2. **`show(Laporan $laporan)`:**
   - Load `'statusLogs.changedByUser'` bersama relasi lainnya.
   - Jika user adalah role `dinas` dengan `instansi` tertentu, pastikan hanya bisa mengakses laporan kategori dinasnya (atau cek konsistensi dengan fitur saat ini).

#### `app/Http/Controllers/Admin/VerifikasiController.php`

1. **Perbaikan Wajib Null-Check Notifikasi:**
   - Bungkus setiap `Notifikasi::create(...)` dengan `if ($laporan->user_id) { ... }` agar laporan dari Guest tidak menyebabkan error `Integrity constraint violation: Column 'user_id' cannot be null`.
2. **`updateStatus(Request $request, Laporan $laporan)`:**
   - **Validasi:**
     ```php
     $validated = $request->validate([
         'status'            => 'required|in:pending,diverifikasi,diproses,selesai,ditolak',
         'tindak_lanjut'     => 'required_if:status,ditolak|nullable|string|max:1000',
         'foto_penyelesaian' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
     ], [
         'tindak_lanjut.required_if' => 'Alasan penolakan wajib diisi jika status laporan ditolak.',
     ]);
     ```
   - **Upload Foto Penyelesaian:** Jika `$request->hasFile('foto_penyelesaian')`, hapus file lama (jika ada) dan simpan ke disk `public` folder `fotos-penyelesaian`.
   - **Catat Audit Trail:** Sebelum meng-update `$laporan`, simpan `$statusLama = $laporan->status;`. Setelah `$laporan->update($updates)`, buat record baru di `LaporanStatusLog`:
     ```php
     LaporanStatusLog::create([
         'laporan_id'  => $laporan->id,
         'changed_by'  => Auth::id(),
         'status_dari' => $statusLama,
         'status_ke'   => $validated['status'],
         'catatan'     => $validated['tindak_lanjut'],
     ]);
     ```
3. **`approve()` & `reject()`:**
   - Juga wajib mencatat ke `LaporanStatusLog` dan melakukan null-check `$laporan->user_id` pada `Notifikasi::create(...)`.
4. **`approveDelete()`:**
   - Jika menghapus laporan yang sudah memiliki `foto_penyelesaian`, ikut hapus file tersebut dari `Storage::disk('public')`.

---

## 7. Checklist Implementasi Backend & Pengujian

### 7.1 Database & Model
- [ ] Buat & jalankan migration `add_guest_and_ticket_fields_to_laporans_table`
- [ ] Buat & jalankan migration `create_laporan_status_logs_table`
- [ ] Buat model `app/Models/LaporanStatusLog.php`
- [ ] Update `app/Models/Laporan.php` (`$fillable`, relasi `statusLogs()`, helper `generateKodeTiket()`, `isGuestReport()`, `nama_pelapor_display`)
- [ ] Update `app/Policies/LaporanPolicy.php` (izinkan `dinas` di `view()`)

### 7.2 Routes & Controllers
- [ ] Tambah 5 route publik di `routes/web.php` (`/lapor`, `/lapor/konfirmasi/{kode}`, `/lacak`, `/lacak/{kode}`)
- [ ] Buat `app/Http/Controllers/GuestLaporanController.php`
- [ ] Update `app/Http/Controllers/Warga/LaporanController.php` (kode tiket, stats, filter status, log awal)
- [ ] Update `app/Http/Controllers/Admin/DashboardController.php` (filter tipe pelapor, search kode tiket, metrik inbox, load statusLogs)
- [ ] Update `app/Http/Controllers/Admin/VerifikasiController.php` (null-check notifikasi guest, required reason on reject, upload `foto_penyelesaian`, insert `LaporanStatusLog`)

### 7.3 Pengujian (`tests/Feature/`)
- [ ] Test Guest dapat membuka `/lapor` dan mengirim laporan tanpa login (`user_id = null`, `kode_tiket` ter-generate, log status awal tercatat).
- [ ] Test Guest dapat melihat halaman konfirmasi dan melacak status via `/lacak/{kode_tiket}` tanpa mengekspos `kontak_pelapor`.
- [ ] Test Warga terdaftar dapat filter status di `/warga/laporan`, edit/hapus hanya saat `pending`, dan gagal edit/hapus jika sudah `diverifikasi`.
- [ ] Test Admin/Dinas dapat memverifikasi, menolak (wajib alasan), memproses, dan menyelesaikan laporan Guest maupun Warga dengan upload foto penyelesaian tanpa error notifikasi `user_id` null, serta audit trail `laporan_status_logs` tercatat rapi.
- [ ] Jalankan seluruh test suite existing (`php artisan test`) untuk memastikan tidak ada regresi.
