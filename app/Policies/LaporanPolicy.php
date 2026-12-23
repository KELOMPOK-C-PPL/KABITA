<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    /**
     * Warga hanya bisa lihat laporan miliknya sendiri.
     * Admin bisa lihat semua laporan.
     * Dinas bisa lihat laporan yang sesuai instansinya.
     */
    public function view(User $user, Laporan $laporan): bool
    {
        if ($user->id === $laporan->user_id || $user->isAdmin()) {
            return true;
        }

        if ($user->isDinas() && $user->instansi) {
            $laporan->loadMissing('kategori');
            return $laporan->kategori?->dinas_terkait === $user->instansi;
        }

        return false;
    }

    /**
     * Hanya pemilik laporan yang bisa edit, dan hanya saat masih pending.
     */
    public function update(User $user, Laporan $laporan): bool
    {
        return $user->id === $laporan->user_id && $laporan->status === 'pending';
    }

    /**
     * Hanya pemilik laporan yang bisa hapus langsung (saat masih pending).
     * Admin bisa hapus via permohonan.
     */
    public function delete(User $user, Laporan $laporan): bool
    {
        return $user->id === $laporan->user_id && $laporan->status === 'pending';
    }
}
