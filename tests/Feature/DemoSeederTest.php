<?php

namespace Tests\Feature;

use App\Models\Konsumen;
use App\Models\Layanan;
use App\Models\Pengguna;
use App\Models\RiwayatLayanan;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_demo_seeder_memuat_setiap_skenario(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertGreaterThanOrEqual(60, Layanan::count());
        $this->assertDatabaseMissing('kanal', ['kode' => 'SVY']);
        $this->assertDatabaseMissing('kanal', ['nama' => 'Surveyor']);

        $teleponSalah = Konsumen::pluck('telepon')->reject(fn ($t) => preg_match('/^\+62[1-9][0-9]{7,12}$/', $t));
        $this->assertEmpty($teleponSalah, 'Telepon di luar format +62: '.$teleponSalah->implode(', '));

        // Diperiksa per layanan skenario, bukan sekadar "ada", supaya tidak lolos karena kebetulan data acak.
        $skenario = fn (string $judul) => Layanan::where('uraian', "Skenario demo: {$judul}")->sole();

        $diperpanjang = $skenario('Perpanjangan Tenggat');
        $this->assertNotSame('', trim((string) DB::table('perpanjangan')->where('layanan_id', $diperpanjang->id)->value('alasan')), 'Perpanjangan beserta alasan');
        $this->assertTrue(DB::table('mart_fact_perpanjangan')->where('layanan_id', $diperpanjang->id)->exists(), 'Perpanjangan masuk data mart');

        $this->assertSame(0, Layanan::where('bentuk', 'lisan')->has('perpanjangan')->count(), 'Perpanjangan hanya untuk layanan tertulis');

        $dialihkan = $skenario('Pengalihan PIC');
        $this->assertTrue(DB::table('riwayat_layanan')->where('layanan_id', $dialihkan->id)->where('jenis', 'penugasan')->whereColumn('pic_lama', '!=', 'pic_baru')->exists(), 'Ada pengalihan PIC');
        $this->assertTrue(DB::table('mart_fact_penugasan')->where('layanan_id', $dialihkan->id)->where('jenis', 'pengalihan')->exists(), 'Pengalihan masuk data mart');

        $penanda = fn (string $judul) => DB::table('mart_v_tenggat_aktif')->where('layanan_id', $skenario($judul)->id)->value('penanda');
        $this->assertSame('mendekati', $penanda('Mendekati Tenggat'));
        $this->assertSame('melewati', $penanda('Melewati Tenggat'));

        // pic.cab1 dan pic.kpm1 tidak diberi data dummy: tidak ada kategori yang mengusulkan divisinya.
        $berdata = ['petugas1', 'pic.klm1', 'pic.klm2', 'pic.pms1'];
        foreach (Pengguna::whereIn('username', $berdata)->where('peran', 'pic')->get() as $pic) {
            $this->assertTrue(Layanan::where('pic_id', $pic->id)->where('status_kode', '!=', 'SELESAI')->exists(), "{$pic->username} punya tugas aktif");
        }

        // Riwayat buatan seeder bukan notifikasi baru: ada isinya, tetapi semuanya sudah dibaca.
        foreach (Pengguna::whereIn('username', $berdata)->get() as $u) {
            $this->assertTrue(RiwayatLayanan::query()->untukPengguna($u)->exists(), "{$u->username} punya riwayat notifikasi");
            $this->assertSame(0, RiwayatLayanan::query()->untukPengguna($u)->belumDibaca($u)->count(), "{$u->username} tanpa notifikasi belum dibaca");
        }
    }
}
