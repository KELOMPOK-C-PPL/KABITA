<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanStatusLog extends Model
{
    use HasFactory;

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

    public function scopeTerbaru($query)
    {
        return $query->latest('created_at')->latest('id');
    }
}
