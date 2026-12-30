<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Transportasi extends Model
{
    use HasFactory;

    public const TYPES = ['Bus', 'Angkot', 'Kereta', 'Feeder'];

    public const STATUSES = ['normal', 'terkendala', 'perbaikan', 'tidak_beroperasi'];

    protected $fillable = [
        'nama_moda',
        'tipe',
        'kode_trayek',
        'rute_asal',
        'rute_tujuan',
        'titik_pemberhentian',
        'jadwal_operasional',
        'tarif',
        'status_operasional',
        'keterangan_operasional',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        if ($keyword === '') {
            return $query;
        }

        $literal = strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $columns = ['nama_moda', 'kode_trayek', 'rute_asal', 'rute_tujuan', 'titik_pemberhentian'];

        return $query->where(function (Builder $subQuery) use ($columns, $literal) {
            foreach ($columns as $column) {
                $subQuery->orWhereRaw("$column LIKE ? ESCAPE '!'", ["%$literal%"]);
            }
        });
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type !== null && $type !== ''
            ? $query->where('tipe', $type)
            : $query;
    }

    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return $status !== null && $status !== ''
            ? $query->where('status_operasional', $status)
            : $query;
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match($this->status_operasional) {
            'normal' => 'emerald',
            'terkendala' => 'amber',
            'perbaikan' => 'blue',
            'tidak_beroperasi' => 'rose',
            default => 'slate',
        };
    }

    public function getTipeBadgeColorAttribute(): string
    {
        return match($this->tipe) {
            'Bus' => 'indigo',
            'Angkot' => 'sky',
            'Kereta' => 'violet',
            'Feeder' => 'amber',
            default => 'slate',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return ucwords(str_replace('_', ' ', $this->status_operasional));
    }

    public static function parseStops(string $route): array
    {
        // A hyphen inside a name (Alun-Alun) is not a separator.
        $stops = preg_split('/(?<!\S)-(?!\S)|,|\R/', $route);

        return array_values(array_filter(array_map('trim', $stops), fn ($stop) => $stop !== ''));
    }
}
