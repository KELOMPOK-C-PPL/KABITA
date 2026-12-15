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
