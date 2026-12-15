<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            if (!Schema::hasColumn('laporans', 'foto_penyelesaian')) {
                $table->string('foto_penyelesaian')->nullable()->after('tindak_lanjut');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('laporans', 'foto_penyelesaian')) {
            Schema::table('laporans', function (Blueprint $table) {
                $table->dropColumn('foto_penyelesaian');
            });
        }
    }
};
