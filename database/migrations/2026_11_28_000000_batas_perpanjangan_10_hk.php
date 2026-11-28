<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pada instalasi baru schema.sql sudah memuat versi ini; migration membuatnya ulang untuk DB lama.
return new class extends Migration
{
    public function up(): void
    {
        $this->gantiTrigger(<<<'SQL'
            SELECT COALESCE(SUM(tambahan_hk), 0) INTO v_total FROM perpanjangan WHERE layanan_id = NEW.layanan_id;
            IF v_total + NEW.tambahan_hk > 10 THEN
              SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Total perpanjangan melebihi 10 hari kerja (POJK 22/2023)';
            END IF;
            SQL, ' FOR UPDATE');
    }

    public function down(): void
    {
        $this->gantiTrigger('', '');
    }

    private function gantiTrigger(string $cekBatas, string $kunci): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS perpanjangan_bi');
        DB::unprepared(<<<SQL
            CREATE TRIGGER perpanjangan_bi BEFORE INSERT ON perpanjangan FOR EACH ROW
            BEGIN
              DECLARE v_status VARCHAR(10);
              DECLARE v_tenggat DATE;
              DECLARE v_total INT;
              SELECT status_kode, tenggat INTO v_status, v_tenggat FROM layanan WHERE id = NEW.layanan_id{$kunci};
              IF v_status = 'SELESAI' THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Layanan sudah selesai, tidak dapat diperpanjang';
              END IF;
              IF v_tenggat IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tenggat belum berjalan (dokumen belum lengkap)';
              END IF;
              {$cekBatas}
              SET NEW.tenggat_lama = v_tenggat;
              SET NEW.tenggat_baru = tambah_hari_kerja(v_tenggat, NEW.tambahan_hk);
              SET NEW.pada = NOW();
            END
            SQL);
    }
};
