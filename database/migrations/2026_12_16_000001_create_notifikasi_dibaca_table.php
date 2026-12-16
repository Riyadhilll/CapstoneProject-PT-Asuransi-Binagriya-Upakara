<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_dibaca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->foreignId('riwayat_layanan_id')->constrained('riwayat_layanan')->cascadeOnDelete();
            $table->timestamp('dibaca_pada')->useCurrent();

            $table->unique(['pengguna_id', 'riwayat_layanan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_dibaca');
    }
};
