<?php

namespace App\Models;

use App\Support\KabupatenBandung;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Laporan extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_DIVERIFIKASI = 'diverifikasi';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DIVERIFIKASI,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
    ];

    /** Status laporan yang boleh tampil ke publik (dashboard, peta, informasi layanan). */
    public const STATUS_PUBLIK = [
        self::STATUS_DIVERIFIKASI,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
    ];

    public const FOTO_DISK = 'public';
    public const FOTO_DIR = 'fotos';
    public const FOTO_PENYELESAIAN_DIR = 'fotos-penyelesaian';
    public const FOTO_MIMES = ['jpeg', 'png', 'jpg', 'webp'];
    public const FOTO_MAX_KB = 5120;

    private const STATUS_BADGE_COLORS = [
        self::STATUS_PENDING      => 'yellow',
        self::STATUS_DIVERIFIKASI => 'blue',
        self::STATUS_DIPROSES     => 'purple',
        self::STATUS_SELESAI      => 'green',
        self::STATUS_DITOLAK      => 'red',
    ];

    private const STATUS_LABELS = [
        self::STATUS_PENDING      => 'Menunggu Verifikasi',
        self::STATUS_DIVERIFIKASI => 'Terverifikasi',
        self::STATUS_DIPROSES     => 'Sedang Ditindaklanjuti',
        self::STATUS_SELESAI      => 'Selesai Ditangani',
        self::STATUS_DITOLAK      => 'Ditolak',
    ];

    public static function fotoValidationRule(bool $required = false): string
    {
        return ($required ? 'required' : 'nullable') . '|file|image|mimes:' . implode(',', self::FOTO_MIMES)
            . '|max:' . self::FOTO_MAX_KB;
    }

    public static function requiredFotoValidationRule(): string
    {
        return self::fotoValidationRule(true);
    }

    public static function fotoValidationMessages(): array
    {
        return [
            'foto.file'  => 'Dokumentasi harus berupa berkas foto.',
            'foto.image' => 'Dokumentasi harus berupa gambar yang valid.',
            'foto.mimes' => 'Format dokumentasi harus JPG, JPEG, PNG, atau WebP.',
            'foto.max'   => 'Ukuran dokumentasi maksimal 5 MB.',
        ];
    }

    public static function reportValidationMessages(): array
    {
        return [
            'judul.required'       => 'Judul laporan wajib diisi.',
            'judul.min'            => 'Judul laporan minimal 5 karakter.',
            'kategori_id.required' => 'Silakan pilih salah satu kategori permasalahan.',
            'deskripsi.required'   => 'Deskripsi kejadian wajib diisi.',
            'deskripsi.min'        => 'Deskripsi kejadian minimal 10 karakter.',
            'wilayah.required'     => 'Wilayah kecamatan wajib dipilih.',
            'latitude.required'    => 'Titik lokasi pada peta belum ditentukan.',
            'longitude.required'   => 'Titik lokasi pada peta belum ditentukan.',
            'foto.required'        => 'Foto bukti wajib diunggah.',
        ] + self::fotoValidationMessages();
    }

    protected $fillable = [
        'kode_tiket',
        'user_id',
        'nama_pelapor',
        'kontak_pelapor',
        'kategori_id',
        'judul',
        'latitude',
        'longitude',
        'wilayah',
        'alamat_detail',
        'deskripsi',
        'foto',
        'tingkat_keparahan',
        'status',
        'tindak_lanjut',
        'foto_penyelesaian',
        'tanggal_selesai',
        'status_penghapusan',
        'alasan_penghapusan',
        'alasan_penolakan_hapus',
        'tanggal_pengajuan_hapus',
    ];

    protected $casts = [
        'latitude'                => 'float',
        'longitude'               => 'float',
        'tanggal_selesai'         => 'datetime',
        'tanggal_pengajuan_hapus' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function komentars()
    {
        return $this->hasMany(Komentar::class);
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function verifikasi()
    {
        return $this->hasOne(Verifikasi::class);
    }

    public function statusLogs()
    {
        return $this->hasMany(LaporanStatusLog::class)->terbaru();
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_DIVERIFIKASI;
    }

    public function scopeUntukPeta(Builder $query): Builder
    {
        return $query->whereIn('status', self::STATUS_PUBLIK)
            ->where(function (Builder $area) {
                $area->whereIn('wilayah', KabupatenBandung::kecamatan())
                    // Lapor Cepat menyimpan nama kabupaten jika kecamatan kosong.
                    ->orWhere(function (Builder $cepat) {
                        $cepat->where('wilayah', 'Kabupaten Bandung');
                        KabupatenBandung::constrainQueryToServiceBounds($cepat);
                    });
            });
    }

    /** Batasi laporan sesuai instansi petugas dinas. */
    public function scopeUntukInstansi(Builder $query, ?User $user): Builder
    {
        if ($user && $user->isDinas() && $user->instansi) {
            $query->whereHas('kategori', fn ($k) => $k->where('dinas_terkait', $user->instansi));
        }

        return $query;
    }

    /** Laporan yang boleh tampil di peta dan beranda: sudah diverifikasi dan berada di Kabupaten Bandung. */
    public function scopeTayangPublik(Builder $query): Builder
    {
        return $query->whereIn('status', self::STATUS_PUBLIK)
            ->whereIn('wilayah', KabupatenBandung::kecamatan());
    }

    /** Cari teks yang sama pada beberapa kolom sekaligus. */
    public function scopeCariTeks(Builder $query, string $teks, array $kolom): Builder
    {
        return $query->where(function (Builder $sub) use ($teks, $kolom) {
            foreach ($kolom as $nama) {
                $sub->orWhere($nama, 'like', "%{$teks}%");
            }
        });
    }

    public function isDiproses(): bool
    {
        return $this->status === self::STATUS_DIPROSES;
    }

    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }

    public function isDitolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    public function isMenungguHapus(): bool
    {
        return $this->status_penghapusan === 'menunggu_verifikasi';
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
            $kode = 'KBT-' . date('Y') . strtoupper(Str::random(4));
        } while (self::where('kode_tiket', $kode)->exists());

        return $kode;
    }

    public function getBadgeColorAttribute(): string
    {
        return self::STATUS_BADGE_COLORS[$this->status] ?? 'gray';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getKeparahanColorAttribute(): string
    {
        return match($this->tingkat_keparahan) {
            'rendah' => 'green',
            'sedang' => 'yellow',
            'tinggi' => 'red',
            default => 'gray',
        };
    }
}
// KABITA
