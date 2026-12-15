<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Laporan extends Model
{
    use HasFactory;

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
        return $this->hasMany(LaporanStatusLog::class)->latest('created_at')->latest('id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isVerified(): bool
    {
        return $this->status === 'diverifikasi';
    }

    public function isDiproses(): bool
    {
        return $this->status === 'diproses';
    }

    public function isSelesai(): bool
    {
        return $this->status === 'selesai';
    }

    public function isDitolak(): bool
    {
        return $this->status === 'ditolak';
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
        return match($this->status) {
            'pending' => 'yellow',
            'diverifikasi' => 'blue',
            'diproses' => 'purple',
            'selesai' => 'green',
            'ditolak' => 'red',
            default => 'gray',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Menunggu Verifikasi',
            'diverifikasi' => 'Terverifikasi',
            'diproses' => 'Sedang Ditindaklanjuti',
            'selesai' => 'Selesai Ditangani',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status),
        };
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
