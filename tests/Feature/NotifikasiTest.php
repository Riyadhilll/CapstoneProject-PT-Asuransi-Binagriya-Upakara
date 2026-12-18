<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function akun(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    private function catatUntuk(Pengguna $pic, string $namaKonsumen = 'Nasabah Uji'): Layanan
    {
        $this->actingAs($this->akun('petugas1'))->post('/layanan', [
            'nama' => $namaKonsumen, 'email' => 'nasabah@contoh.id', 'telepon' => '081234567890',
            'kanal_id' => 1, 'kategori_id' => 1, 'jenis' => 'pengaduan', 'bentuk' => 'lisan',
            'uraian' => 'Uji notifikasi riwayat', 'diterima_pada' => now()->subHour()->format('Y-m-d\TH:i'),
            'divisi_tujuan_id' => $pic->divisi_id, 'pic_id' => $pic->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Layanan::latest('id')->firstOrFail();
    }

    public function test_riwayat_baru_dan_pembaruan_muncul_di_notifikasi(): void
    {
        $pic = $this->akun('pic.klm1');
        $layanan = $this->catatUntuk($pic, 'Budi Santoso');

        $this->actingAs($pic)->post("/layanan/{$layanan->id}/status", [
            'status_kode' => 'PROSES',
            'catatan' => 'Sedang ditindaklanjuti',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($this->akun('petugas1'))
            ->get('/notifikasi')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Layanan baru dicatat')
            ->assertSee('Status diubah: Menunggu Penanganan → Dalam Proses');
    }

    public function test_pic_hanya_melihat_notifikasi_layanan_miliknya(): void
    {
        $pic1 = $this->akun('pic.klm1');
        $pic2 = $this->akun('pic.klm2');
        $layanan = $this->catatUntuk($pic1, 'Siti Rahma');
        $riwayat = $layanan->riwayat()->firstOrFail();

        $this->actingAs($pic2)
            ->get('/notifikasi')
            ->assertOk()
            ->assertDontSee('Siti Rahma');

        $this->actingAs($pic2)
            ->get("/notifikasi/{$riwayat->id}/baca")
            ->assertForbidden();
    }

    public function test_tandai_satu_dan_semua_notifikasi_dibaca(): void
    {
        $pic = $this->akun('pic.klm1');
        $layanan = $this->catatUntuk($pic, 'Andi Wijaya');

        $this->actingAs($pic)->post("/layanan/{$layanan->id}/status", [
            'status_kode' => 'PROSES',
            'catatan' => 'Cek berkas',
        ])->assertRedirect();

        $riwayat = $layanan->riwayat()->latest('id')->firstOrFail();

        $this->actingAs($pic)
            ->get("/notifikasi/{$riwayat->id}/baca")
            ->assertRedirect("/layanan/{$layanan->id}");

        $this->assertDatabaseHas('notifikasi_dibaca', [
            'pengguna_id' => $pic->id,
            'riwayat_layanan_id' => $riwayat->id,
        ]);

        $this->actingAs($pic)
            ->post('/notifikasi/baca-semua')
            ->assertRedirect();

        $this->actingAs($pic)
            ->get('/notifikasi?filter=belum')
            ->assertOk()
            ->assertSee('Belum Dibaca (0)');
    }
}
