<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Fase 2 (SOW B.8): fakta penugasan, tepat_waktu NULL untuk layanan selesai saat diterima,
// dan view mart_v_layanan. Pada instalasi baru schema.sql sudah memuat semuanya; migration ini
// menyusulkannya ke DB lama dengan mengambil definisi dari schema.sql agar tidak ada dua salinan.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared($this->ambil('/CREATE TABLE IF NOT EXISTS mart_fact_penugasan .*?;/s'));
        $this->gantiProsedur($this->prosedur());
        DB::unprepared($this->ambil('/CREATE OR REPLACE VIEW mart_v_layanan AS.*?;/s'));
        DB::unprepared('CALL mart_jalankan_etl(NULL)'); // isi ulang mart lama dengan aturan baru, tanpa menunggu ETL malam
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS mart_v_layanan');
        $lama = preg_replace('/\s*(DELETE FROM|INSERT INTO) mart_fact_penugasan[^;]*;/', '', $this->prosedur());
        $this->gantiProsedur(str_replace(
            'WHEN l.selesai_saat_diterima THEN NULL',
            'WHEN l.selesai_saat_diterima THEN TRUE',
            $lama,
        ));
        DB::unprepared('DROP TABLE IF EXISTS mart_fact_penugasan');
        DB::unprepared('CALL mart_jalankan_etl(NULL)');
    }

    private function prosedur(): string
    {
        return preg_replace('/\s*\$\$$/', '', $this->ambil('/CREATE PROCEDURE mart_jalankan_etl.*?\nEND \$\$/s'));
    }

    private function gantiProsedur(string $sql): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS mart_jalankan_etl');
        DB::unprepared($sql);
    }

    private function ambil(string $pola): string
    {
        preg_match($pola, file_get_contents(database_path('sql/schema.sql')), $m) || throw new RuntimeException("Pola tidak ditemukan di schema.sql: {$pola}");

        return $m[0];
    }
};
