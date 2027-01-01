<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pada instalasi baru schema.sql sudah memuat kolom ini; migration hanya melonggarkan NOT NULL di DB lama, isinya tetap.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE konsumen MODIFY email VARCHAR(150) NULL');
    }

    // Sengaja gagal bila sudah ada konsumen tanpa email, daripada mengisi data palsu.
    public function down(): void
    {
        DB::statement('ALTER TABLE konsumen MODIFY email VARCHAR(150) NOT NULL');
    }
};
