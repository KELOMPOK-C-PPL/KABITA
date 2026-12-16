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
            Schema::table('laporans', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }

        // 2. Tambah kolom tiket, identitas pelapor tamu, & alamat detail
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
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('laporans', 'kode_tiket')) {
            Schema::table('laporans', function (Blueprint $table) {
                $table->dropUnique('laporans_kode_tiket_unique');
            });
        }

        Schema::table('laporans', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('laporans', 'kode_tiket') ? 'kode_tiket' : null,
                Schema::hasColumn('laporans', 'nama_pelapor') ? 'nama_pelapor' : null,
                Schema::hasColumn('laporans', 'kontak_pelapor') ? 'kontak_pelapor' : null,
                Schema::hasColumn('laporans', 'alamat_detail') ? 'alamat_detail' : null,
            ]));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
